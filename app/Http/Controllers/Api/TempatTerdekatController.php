<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TempatTerdekat;
use Illuminate\Http\Request;

class TempatTerdekatController extends Controller
{
    public function index(){
        return response()->json([
            'status' => 'success',
            'data' => TempatTerdekat::all()
        ], 200);
    }

    public function show($id){
        $tempat = TempatTerdekat::find($id);

        if (! $tempat) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data tempat terdekat tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $tempat
        ], 200); 
    }

    public function store(Request $request){
        $validated = $request->validate([
            'nama_tempat' => 'required|string|max:255',
            'jarak' => 'required|string|max:255',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $tempat = TempatTerdekat::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Tempat terdekat berhasil ditambahkan',
            'data' => $tempat
        ], 201);
    }

    public function update(Request $request, $id){
        $tempat = TempatTerdekat::find($id);

        if (! $tempat) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data tempat terdekat tidak ditemukan'
            ], 404);
        }

        $validated = $request->validate([
            'nama_tempat' => 'sometimes|required|string|max:255',
            'jarak' => 'sometimes|required|string|max:255'
        ]);

        $validated['id_admin'] = $request->user()->id;

        $tempat->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Tempat terdekat berhasil diperbarui',
            'data' => $tempat
        ], 200);
    }

    public function destroy($id){
        $tempat = TempatTerdekat::find($id);

        if (! $tempat) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data tempat terdekat tidak ditemukan'
            ], 404);
        }

        $tempat->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Tempat terdekat berhasil dihapus'
        ], 200);
    }
}
