<?php

namespace App\Services;

use App\Models\Kasbon;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Menentukan kas bon mana yang boleh menjadi sumber uang sebuah pengeluaran. */
class KasbonPicker
{
    public function resolve(User $user, Project $project, ?int $kasbonId): ?Kasbon
    {
        if (! $kasbonId) {
            if (! $user->isManager()) {
                $this->fail('Pilih kas bon yang dipakai. Jika belum ada, ajukan kas bon dulu.');
            }

            return null;
        }

        $kasbon = $project->kasbons()->find($kasbonId);
        if (! $kasbon) {
            $this->fail('Kas bon itu bukan milik project yang dipilih.');
        }
        if (! $user->isManager() && $kasbon->user_id !== $user->id) {
            $this->fail('Kas bon itu bukan milik Anda.');
        }

        return $kasbon;
    }

    /** @return Collection<int, array{id: int, project_id: int, label: string}> */
    public function options(User $user): Collection
    {
        return Kasbon::visibleTo($user)->withSpent()
            ->when(! $user->isManager(), fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('date')->orderByDesc('id')->get()
            ->map(fn (Kasbon $k) => [
                'id' => $k->id,
                'project_id' => $k->project_id,
                'label' => $k->date->format('d/m/Y')." · {$k->holder_name} · "
                    .($k->over > 0 ? 'lebih '.rupiah($k->over) : 'sisa '.rupiah($k->remaining)),
            ]);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['kasbon_id' => $message]);
    }
}
