<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FasilitasController extends Controller
{
    public function index(){
        return response()->json([
            'status' => 'success',
            'data' => Fasilitas::all()
        ], 200);
    }

    public function store(Request $request){
        $validated = $request->validate([
            'nama_fasilitas' => 'required|string|max:255',
            'kategori' => 'required|string|max:255',
        ]);

        $validated['id_admin'] = $request->user()->id;
        $validated['slug'] = Str::slug($request->nama_fasilitas);

        $fasilitas = Fasilitas::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Fasilitas berhasil ditambahkan',
            'data' => $fasilitas
        ], 201);
    }

    public function update(Request $request, $id) {
        $fasilitas = Fasilitas::find($id);

        if (! $fasilitas) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fasilitas tidak ditemukan'
            ], 404);
        }

        $validated = $request->validate([
            'nama_fasilitas' => 'sometimes|required|string|max:255',
            'kategori' => 'sometimes|required|string|max:255',
        ]);

        $validated['id_admin'] = $request->user()->id;
        $validated['slug'] = Str::slug($request->nama_fasilitas);

        $fasilitas->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Fasilitas berhasil diperbarui',
            'data' => $fasilitas
        ], 200);
    }

    public function destroy($id) {
        $fasilitas = Fasilitas::find($id);

        if (! $fasilitas) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fasilitas tidak ditemukan'
            ], 404);
        }

        $fasilitas->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Fasilitas berhasil dihapus'
        ], 200);
    }
}
