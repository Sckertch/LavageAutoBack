<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:20480|mimes:jpg,jpeg,png,gif,webp,pdf',
            'path' => 'nullable|string|max:255',
        ]);

        $file = $request->file('file');

        // Sécurité : nettoie le path pour éviter la traversée de répertoire
        $folder   = ltrim(str_replace('..', '', $request->input('path', '')), '/');
        $filename = ($folder ? $folder . '/' : '') . $file->getClientOriginalName();

        if (Storage::disk('cdn')->exists($filename)) {
            return response()->json([
                'message'  => 'Un fichier avec ce nom existe déjà.',
                'filename' => $filename,
            ], 409);
        }

        Storage::disk('cdn')->put($filename, file_get_contents($file));

        return response()->json([
            'message'  => 'Fichier uploadé avec succès',
            'filename' => $filename,
            'url'      => Storage::disk('cdn')->url($filename),
        ], 201);
    }

    public function index(Request $request)
    {
        $path = $request->query('path', '');
        // Sécurité : empêche la traversée de répertoire
        $path = ltrim(str_replace('..', '', $path), '/');

        $disk = Storage::disk('cdn');

        $directories = collect($disk->directories($path))->map(fn($dir) => [
            'type' => 'directory',
            'name' => basename($dir),
            'path' => $dir,
        ])->values();

        $files = collect($disk->files($path))
            ->filter(fn($f) => preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $f))
            ->map(fn($f) => [
                'type'     => 'file',
                'name'     => basename($f),
                'path'     => $f,
                'url'      => $disk->url($f),
                'size'     => $disk->size($f),
            ])->values();

        return response()->json([
            'current_path' => $path,
            'directories'  => $directories,
            'files'        => $files,
        ]);
    }

    public function destroy(Request $request)
    {
        $request->validate([
            'path' => 'required|string|max:500',
        ]);

        $path = ltrim(str_replace('..', '', $request->input('path')), '/');

        if (!Storage::disk('cdn')->exists($path)) {
            return response()->json(['message' => 'Fichier introuvable.'], 404);
        }

        Storage::disk('cdn')->delete($path);

        return response()->json(['message' => 'Image supprimée avec succès.'], 200);
    }

    public function createDirectory(Request $request)
    {
        $request->validate([
            'path' => 'required|string|max:255',
        ]);

        $path = ltrim(str_replace('..', '', $request->input('path')), '/');

        if (Storage::disk('cdn')->directoryExists($path)) {
            return response()->json(['message' => 'Ce dossier existe déjà.'], 409);
        }

        Storage::disk('cdn')->makeDirectory($path);

        return response()->json([
            'message' => 'Dossier créé avec succès.',
            'path'    => $path,
            'name'    => basename($path),
        ], 201);
    }

    public function deleteDirectory(Request $request)
    {
        $request->validate([
            'path' => 'required|string|max:500',
        ]);

        $path = ltrim(str_replace('..', '', $request->input('path')), '/');

        if (!Storage::disk('cdn')->directoryExists($path)) {
            return response()->json(['message' => 'Dossier introuvable.'], 404);
        }

        Storage::disk('cdn')->deleteDirectory($path);

        return response()->json(['message' => 'Dossier supprimé avec succès.'], 200);
    }
}
