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
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan'
            ], 404);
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
            'fasilitas_ids' => 'nullable|array',
            'fasilitas_ids.*' => 'exists:fasilitas,id',
        ]);

        $adminId = $request->user()->id;
        $validated['id_admin'] = $adminId;

        $fasilitasIds = $validated['fasilitas_ids'] ?? [];
        unset($validated['fasilitas_ids']);

        $kamar = Kamar::create($validated);

        if (!empty($fasilitasIds)) {
            $syncData = [];
            foreach ($fasilitasIds as $fasilitasId) {
                $syncData[$fasilitasId] = ['id_admin' => $adminId];
            }
            $kamar->fasilitas()->sync($syncData);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Kamar berhasil ditambahkan',
            'data' => $kamar->load('fasilitas')
        ], 201);
    }

    public function update(Request $request, $id){
        $kamar = Kamar::find($id);

        if (! $kamar){
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan'
            ], 404);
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
            'fasilitas_ids' => 'nullable|array',
            'fasilitas_ids.*' => 'exists:fasilitas,id',
        ]);

        $adminId = $request->user()->id;
        $validated['id_admin'] = $adminId;

        $hasFasilitas = $request->has('fasilitas_ids');
        $fasilitasIds = $validated['fasilitas_ids'] ?? [];
        unset($validated['fasilitas_ids']);

        $kamar->update($validated);

        if ($hasFasilitas) {
            $syncData = [];
            if (is_array($fasilitasIds)) {
                foreach ($fasilitasIds as $fasilitasId) {
                    $syncData[$fasilitasId] = ['id_admin' => $adminId];
                }
            }
            $kamar->fasilitas()->sync($syncData);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Data berhasil diperbarui',
            'data' => $kamar
        ], 200);
    }

    public function destroy($id){
        $kamar = Kamar::find($id);

        if (! $kamar){
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan'
            ], 404);
        }

        $kamar->fasilitas()->detach();
        $kamar->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Kamar berhasil dihapus'
        ], 200);
    }
}
