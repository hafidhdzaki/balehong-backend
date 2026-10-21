<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use Illuminate\Http\Request;

class KamarController extends Controller
{
    public function index() {
        $kamar = Kamar::with('fasilitas')->get();

        return response()->json([
            'status' => 'success',
            'data' => $kamar
        ], 200);
    }

    public function show($id){
        $kamar = Kamar::with('fasilitas')->find($id);

        if (! $kamar) {
            return response()->json(['message' => 'Kamar tidak ditemukan'], 400);
        }

        return response()->json([
            'status' => 'success',
            'data' => $kamar
        ], 200);
    }

    public function store(Request $request){
        $validated = $request->validate([
            'nama_kamar' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'luas' => 'required|string',
            'kapasitas' => 'required|integer',
            'harga_harian' => 'required|numeric',
            'harga_mingguan' => 'required|numeric',
            'harga_bulanan' => 'required|numeric',
            'gambar' => 'required|string',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $kamar = Kamar::created($validated);

        return response()->json([
            'message' => 'Kamar berhasil ditambahkan',
            'data' => $kamar
        ], 201);
    }

    public function update(Request $request, $id){
        $kamar = Kamar::find($id);

        if (! $kamar){
            return response()->json(['message' => 'Kamar tidak ditemukan'], 404);
        }

        $validated = $request->validate([
            'nama_kamar' => 'sometimes|required|string|max:255',
            'deskripsi' => 'sometimes|required|string',
            'luas' => 'sometimes|required|string',
            'kapasitas' => 'sometimes|required|integer',
            'harga_harian' => 'sometimes|required|numeric',
            'harga_mingguan' => 'sometimes|required|numeric',
            'harga_bulanan' => 'sometimes|required|numeric',
            'gambar' => 'sometimes|required|string',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $kamar->updated($validated);

        return response()->json([
            'message' => 'Data berhasil diperbarui',
            'data' => $kamar
        ], 200);
    }

    public function destroy($id){
        $kamar = Kamar::find($id);

        if (! $kamar){
            return response()->json(['massage' => 'Kamar tidak ditemukan'], 404);
        }

        $kamar->delete();

        return response()->json([
            'message' => 'Kamar berhasil dihapus'
        ], 200);
    }
}
