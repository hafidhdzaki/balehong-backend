<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Galeri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GaleriController extends Controller
{
    public function index(){
        $galeri = Galeri::latest()->get();

        return response()->json([
            'status' => 'success',
            'data' => $galeri
        ], 200);
    }

    public function show($id){
        $galeri = Galeri::find($id);

        if (! $galeri) {
            return response()->json([
                'status' => 'error',
                'message' => 'Foto galeri tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $galeri
        ], 200);
    }

    public function store(Request $request){
        $validated = $request->validate([
            'foto' => 'required|image|mimes:jpeg,png,jpg,webp|max:10240',
            'kategori' => 'required|string|max:255',
        ]);

        $adminId = $request->user()->id;

        if ($request->hasFile('foto')) {
            $file = $request->file('foto');

            [$width, $height] = getimagesize($file->getRealPath());
            
            $path = $file->store('galeri', 'public');

            $validated['foto'] = $path;
            $validated['width'] = $width;
            $validated['height'] = $height;
        }

        $validated['id_admin'] = $adminId;

        $galeri = Galeri::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Foto galeri berhasil ditambahkan',
            'data' => $galeri
        ], 201);
    }

    public function destroy($id){
        $galeri = Galeri::find($id);

        if (! $galeri){
            return response()->json([
                'status' => 'error',
                'message' => 'Foto galeri tidak ditemukan'
            ], 404);
        }

        if ($galeri->foto) {
            Storage::disk('public')->delete($galeri->foto);
        }

        $galeri->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Foto galeri berhasil dihapus'
        ], 200);
    }
}
