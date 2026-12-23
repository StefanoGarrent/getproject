<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Project;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

trait SavesRecords
{
    protected function photoRule(): string
    {
        return 'nullable|file|mimes:jpg,jpeg,png,webp,gif|max:5120';
    }

    protected function moneyRule(int $min = 0): string
    {
        return "required|integer|min:{$min}|max:".config('getproject.max_money');
    }

    /**
     * Jalankan penyimpanan dalam satu transaksi dengan baris project terkunci, sehingga
     * pemeriksaan batas dan kas bon tidak bisa didahului permintaan lain.
     *
     * @param  Closure(Project): mixed  $save
     */
    protected function withProject(User $user, int $projectId, ?int $previousProjectId, Closure $save): mixed
    {
        return DB::transaction(function () use ($user, $projectId, $previousProjectId, $save) {
            Project::whereIn('id', array_filter([$projectId, $previousProjectId]))->orderBy('id')->lockForUpdate()->get();

            return $save(Project::visibleTo($user)->findOrFail($projectId));
        }, attempts: 3);
    }

    /**
     * Simpan unggahan baru lalu jalankan $save. Berkas baru dibuang jika gagal, berkas lama dibuang jika berhasil.
     *
     * @param  Closure(?string): mixed  $save  menerima lokasi berkas baru, atau null jika tidak ada
     */
    protected function withUpload(Request $request, string $field, string $folder, ?string $oldPath, Closure $save): mixed
    {
        $path = $request->file($field)?->store($folder, 'local') ?: null;

        try {
            $result = $save($path);
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        if ($path && $oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return $result;
    }

    /** @param  Closure(?string): mixed  $save */
    protected function withPhoto(Request $request, ?string $oldPath, Closure $save): mixed
    {
        return $this->withUpload($request, 'photo', 'bukti', $oldPath, $save);
    }
}
