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
        ]);

        $file     = $request->file('file');
        $filename = $file->getClientOriginalName(); // ← nom original conservé

        // Vérifie si le fichier existe déjà
        if (Storage::disk('cdn')->exists($filename)) {
            return response()->json([
                'message' => 'Un fichier avec ce nom existe déjà.',
                'filename' => $filename,
            ], 409); // 409 Conflict
        }

        Storage::disk('cdn')->put($filename, file_get_contents($file));

        return response()->json([
            'message'  => 'Fichier uploadé avec succès',
            'filename' => $filename,
            'url'      => Storage::disk('cdn')->url($filename),
        ], 201);
    }
}
