<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    public function showBySlug($slug) {
        $kamar = Kamar::with('fasilitas')->where('slug', $slug)->first();

        if (! $kamar) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'status'  => 'success',
            'data' => $kamar 
        ], 200);
    }

    public function store(Request $request){
        $validated = $request->validate([
            'nama_kamar' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'jenis_kasur' => 'nullable|string|max:255',
            'status' => 'nullable|in:available,not_available',
            'luas' => 'required|string',
            'kapasitas' => 'required|integer',
            'harga_harian' => 'required|numeric',
            'harga_mingguan' => 'required|numeric',
            'harga_bulanan' => 'required|numeric',
            'gambar' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'link_booking'  => 'nullable|string|max:500',
            'fasilitas_ids' => 'nullable|array',
            'fasilitas_ids.*' => 'exists:fasilitas,id',
        ]);

        $adminId = $request->user()->id;

        if ($request->hasFile('gambar')) {
            $path = $request->file('gambar')->store('kamar', 'public');
            $validated['gambar'] = $path;
        }

        $fasilitasIds = $validated['fasilitas_ids'] ?? [];
        unset($validated['fasilitas_ids']);

        $validated['id_admin'] = $adminId;
        $validated['slug'] = Str::slug($request->nama_kamar);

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
            'gambar' => 'sometimes|image|mimes:jpeg,png,jpg,webp|max:2048',
            'fasilitas_ids' => 'nullable|array',
            'fasilitas_ids.*' => 'exists:fasilitas,id',
        ]);

        $adminId = $request->user()->id;

        if ($request->hasFile('gambar')){
            if ($kamar->gambar){
                Storage::disk('public')->delete($kamar->gambar);
            }
            $validated['gambar'] = $request->file('gambar')->store('kamar', 'public');
        }

        $hasFasilitas = $request->has('fasilitas_ids');
        $fasilitasIds = $validated['fasilitas_ids'] ?? [];
        unset($validated['fasilitas_ids']);
        
        $validated['id_admin'] = $adminId;

        if ($request->has('nama_kamar')){
            $validated['slug'] = Str::slug($request->nama_kamar);
        }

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

        if ($kamar->gambar){
            Storage::disk('public')->delete($kamar->gambar);
        }

        $kamar->fasilitas()->detach();
        $kamar->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Kamar berhasil dihapus'
        ], 200);
    }
}
