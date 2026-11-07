<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProfilBrand;
use Illuminate\Http\Request;

class ProfilBrandController extends Controller
{
    public function index()
    {
        $profil = ProfilBrand::first();

        return response()->json([
            'status' => 'success',
            'data' => $profil
        ], 200);
    }

    public function update(Request $request, $id)
    {
        $profil = ProfilBrand::find($id);

        if (!$profil) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data profil tidak ditemukan'
            ], 404);
        }

        $validated = $request->validate([
            'nama_brand' => 'sometimes|required|string|max:255',
            'hero_title' => 'nullable|string|max:255',
            'hero_description' => 'nullable|string',
            'cerita_title' => 'nullable|string|max:255',
            'cerita_description'=> 'nullable|string',
            'no_telp' => 'sometimes|required|string|max:20',
            'alamat' => 'sometimes|required|string',
            'maps_url' => 'nullable|string|max:500',
            'instagram' => 'nullable|string|max:255',
            'tiktok' => 'nullable|string|max:255',
            'video_1' => 'nullable|string|max:500',
            'video_2' => 'nullable|string|max:500',
            'video_3' => 'nullable|string|max:500',
            'visi' => 'nullable|string',
            'misi' => 'nullable|string',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $profil->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Profil brand berhasil diperbarui',
            'data' => $profil
        ], 200);
    }
}
