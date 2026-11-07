<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ulasan;
use Illuminate\Http\Request;

class UlasanController extends Controller
{
    public function index(){
        $ulasan = Ulasan::where('status', 'publish')->latest()->get();

        return response()->json([
            'status' => 'success',
            'data' => $ulasan
        ], 200);
    }

    public function indexAdmin(){
        $ulasan = Ulasan::latest()->get();

        return response()->json([
            'status' => 'success',
            'data' => $ulasan
        ], 200);
    }

    public function store(Request $request){
        $validated = $request->validate([
            'nama_pengunjung' => 'nullable|string|max:255',
            'rating' => 'required|integer|min:1|max:5',
            'teks' => 'required|string',
        ]);

        $validated['nama_pengunjung'] = $validated['nama_pengunjung'] ?? 'Anonim';
        $validated['status'] = 'publish';

        $ulasan = Ulasan::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Ulasan berhasil dikirim',
            'data' => $ulasan
        ], 201);
    }

    public function updateStatus(Request $request, $id){
        $ulasan = Ulasan::find($id);

        if (! $ulasan) {
            return response()->json([
                'status' => 'error',
                'message' => 'Ulasan tidak ditemukan'
            ], 404);
        }

        $validated = $request->validate([
            'status' => 'required|in:publish,arsip'
        ]);

        $ulasan->update([
            'status' => $validated['status'],
            'id_admin' => $request->user()->id
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Status ulasan berhasil diperbarui',
            'data' => $ulasan
        ], 200);
    }

    public function destroy($id){
        $ulasan = Ulasan::find($id);

        if (! $ulasan){
            return response()->json([
                'status' => 'error',
                'message' => 'Ulasan tidak ditemukan'
            ], 404);
        }

        $ulasan->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Ulasan berhasil dihapus'
        ], 200);
    }
}
