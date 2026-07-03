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
        // On génère un nom unique pour éviter les collisions et les noms malveillants
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();

        // Storage gère le path proprement, pas de path absolu hardcodé
        Storage::disk('cdn')->put($filename, file_get_contents($file));

        return response()->json([
            'message'  => 'Fichier uploadé avec succès',
            'filename' => $filename,
            'url'      => Storage::disk('cdn')->url($filename),
        ], 201);
    }
}
