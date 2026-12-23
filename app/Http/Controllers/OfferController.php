<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\LetterReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OfferController extends Controller
{
    /** Baca isi berkas tanpa menyimpannya. Berkasnya sendiri tersimpan bersama formulir project. */
    public function read(Request $request, LetterReader $reader): JsonResponse
    {
        $file = $request->validate(['offer' => ['required', ...self::rules()]], self::messages())['offer'];

        try {
            return response()->json($reader->read($file->getRealPath(), strtolower($file->getClientOriginalExtension())));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(int $id): StreamedResponse
    {
        $project = Project::findOrFail($id);
        abort_unless($project->offer_path && Storage::disk('local')->exists($project->offer_path), 404);

        // Hanya PDF yang dibuka di browser; jenis lain diunduh.
        $isPdf = str_ends_with(strtolower($project->offer_name), '.pdf');

        return Storage::disk('local')->response(
            $project->offer_path, $project->offer_name,
            ['Content-Type' => $isPdf ? 'application/pdf' : 'application/octet-stream'],
            $isPdf ? 'inline' : 'attachment',
        );
    }

    public static function rules(): array
    {
        return ['file', 'extensions:'.implode(',', LetterReader::EXTENSIONS), 'max:10240'];
    }

    public static function messages(): array
    {
        return [
            'offer.extensions' => 'Berkas penawaran harus PDF, DOCX, TXT, MD, atau CSV.',
            'offer.max' => 'Berkas penawaran paling besar 10 MB.',
            'offer.uploaded' => 'Berkas penawaran gagal diunggah. Ukuran paling besar 10 MB.',
        ];
    }
}
