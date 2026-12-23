<?php

namespace App\Http\Controllers;

use App\Models\Kasbon;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PhotoController extends Controller
{
    public function __invoke(Request $request, string $type, int $id): StreamedResponse
    {
        $model = $type === 'kasbon' ? Kasbon::class : Purchase::class;
        $path = $model::visibleTo($request->user())->findOrFail($id)->photo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
