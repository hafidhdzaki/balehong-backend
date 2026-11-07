<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Peraturan;
use Illuminate\Http\Request;

class PeraturanController extends Controller
{
    public function index()
    {
        $peraturan = Peraturan::all();

        return response()->json([
            'status' => 'success',
            'data' => $peraturan
        ], 200);
    }

    public function show($id) {
        $peraturan = Peraturan::find($id);

        if (! $peraturan) {
            return response()->json([
                'status' => 'error',
                'message' => 'Peraturan tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $peraturan
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'deskripsi' => 'required|string',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $peraturan = Peraturan::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Peraturan berhasil ditambahkan',
            'data' => $peraturan
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $peraturan = Peraturan::find($id);

        if (!$peraturan) {
            return response()->json([
                'status' => 'error',
                'message' => 'Peraturan tidak ditemukan'
            ], 404);
        }

        $validated = $request->validate([
            'deskripsi' => 'required|string',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $peraturan->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Peraturan berhasil diperbarui',
            'data' => $peraturan
        ], 200);
    }

    public function destroy($id)
    {
        $peraturan = Peraturan::find($id);

        if (!$peraturan) {
            return response()->json([
                'status' => 'error',
                'message' => 'Peraturan tidak ditemukan'
            ], 404);
        }

        $peraturan->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Peraturan berhasil dihapus'
        ], 200);
    }
}
