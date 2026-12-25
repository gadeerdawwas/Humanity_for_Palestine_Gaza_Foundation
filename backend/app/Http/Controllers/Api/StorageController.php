<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Image uploads for the admin pages. Files go to public/uploads/{bucket}/{path}.
 */
class StorageController extends Controller
{
    public const BUCKETS = ['gallery-images', 'initiative-images', 'project-images', 'hero-images'];

    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'avif', 'ico'];

    public function upload(Request $request, string $bucket): JsonResponse
    {
        abort_unless(in_array($bucket, self::BUCKETS, true), 404, 'Unknown bucket');

        $request->validate([
            'path' => ['required', 'string', 'max:500'],
            'file' => ['required', 'file', 'max:20480', 'mimes:jpg,jpeg,png,gif,webp,svg,avif,ico'],
        ]);

        $path = $this->safePath($request->input('path'));
        if ($path === null) {
            return response()->json(['error' => ['message' => 'Invalid file path']], 422);
        }

        $full = "$bucket/$path";
        $disk = Storage::disk('uploads');

        if ($disk->exists($full) && ! $request->boolean('upsert')) {
            return response()->json(['error' => ['message' => 'The resource already exists']], 409);
        }

        $disk->putFileAs(dirname($full), $request->file('file'), basename($full));

        return response()->json(['data' => ['path' => $path, 'url' => $disk->url($full)]], 201);
    }

    public function remove(Request $request, string $bucket): JsonResponse
    {
        abort_unless(in_array($bucket, self::BUCKETS, true), 404, 'Unknown bucket');

        $paths = (array) $request->input('paths', []);
        $disk = Storage::disk('uploads');
        $removed = [];

        foreach ($paths as $path) {
            $path = is_string($path) ? $this->safePath($path) : null;
            if ($path !== null && $disk->exists("$bucket/$path")) {
                $disk->delete("$bucket/$path");
                $removed[] = $path;
            }
        }

        return response()->json(['data' => $removed]);
    }

    /** Refuse paths that try to leave the bucket folder. */
    private function safePath(string $path): ?string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        if ($path === '' || str_contains($path, '..') || ! preg_match('#^[A-Za-z0-9._/\-]+$#', $path)) {
            return null;
        }

        // The saved name must end with an image extension, so nothing uploaded can run as code.
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($extension, self::EXTENSIONS, true)) {
            return null;
        }

        return $path;
    }
}
