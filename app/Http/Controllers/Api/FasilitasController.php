<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use Illuminate\Http\Request;

class FasilitasController extends Controller
{
    public function index(){
        return reponse()->json([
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

        $fasilitas = Fasilitas::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Fasilitas berhasil ditambahkan',
            'data' => $fasilitas
        ], 201);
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
