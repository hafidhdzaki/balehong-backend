<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GaleriResource;
use App\Models\Galeri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GaleriController extends Controller
{
    public function index(Request $request)
    {
        $query = Galeri::latest();

        $categoryInput = $request->query('category') ?? $request->query('kategori');

        if ($categoryInput && strtolower($categoryInput) !== 'all') {
            $cat = strtolower(trim($categoryInput));
            $mapped = match ($cat) {
                'rooms', 'room' => ['rooms', 'room', 'kamar', 'Kamar', 'Gambar Kamar'],
                'facilities', 'facility' => ['facilities', 'facility', 'fasilitas', 'Fasilitas', 'Gambar Fasilitas'],
                'views', 'ambience' => ['views', 'view', 'ambience', 'suasana', 'Suasana', 'Gambar Suasana'],
                'visitors', 'visitor' => ['visitors', 'visitor', 'pengunjung', 'Pengunjung', 'Gambar Pengunjung'],
                default => [$categoryInput],
            };

            $query->whereIn('kategori', $mapped);
        }

        return response()->json([
            'status' => 'success',
            'data' => GaleriResource::collection($query->get()),
        ], 200);
    }

    public function show($id)
    {
        $galeri = Galeri::find($id);

        if (! $galeri) {
            return response()->json([
                'status' => 'error',
                'message' => 'Foto galeri tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => new GaleriResource($galeri),
        ], 200);
    }

    public function store(Request $request)
    {
        $this->normalizeInput($request);

        $validated = $request->validate([
            'foto' => 'required|image|mimes:jpeg,png,jpg,webp|max:10240',
            'kategori' => 'required|string|max:255',
        ]);

        $adminId = $request->user()->id;

        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            $size = @getimagesize($file->getRealPath());

            if ($size === false) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Berkas gambar tidak valid',
                ], 422);
            }

            $validated['foto'] = $file->store('galeri', 'public');
            $validated['width'] = $size[0];
            $validated['height'] = $size[1];
        }

        $validated['id_admin'] = $adminId;

        $galeri = Galeri::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Foto galeri berhasil ditambahkan',
            'data' => new GaleriResource($galeri),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $galeri = Galeri::find($id);

        if (! $galeri) {
            return response()->json([
                'status' => 'error',
                'message' => 'Foto galeri tidak ditemukan',
            ], 404);
        }

        $this->normalizeInput($request);

        $validated = $request->validate([
            'foto' => 'sometimes|image|mimes:jpeg,png,jpg,webp|max:10240',
            'kategori' => 'sometimes|required|string|max:255',
        ]);

        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            $size = @getimagesize($file->getRealPath());

            if ($size === false) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Berkas gambar tidak valid',
                ], 422);
            }

            if ($galeri->foto) {
                Storage::disk('public')->delete($galeri->foto);
            }

            $validated['foto'] = $file->store('galeri', 'public');
            $validated['width'] = $size[0];
            $validated['height'] = $size[1];
        }

        $validated['id_admin'] = $request->user()->id;

        $galeri->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Foto galeri berhasil diperbarui',
            'data' => new GaleriResource($galeri),
        ], 200);
    }

    public function destroy($id)
    {
        $galeri = Galeri::find($id);

        if (! $galeri) {
            return response()->json([
                'status' => 'error',
                'message' => 'Foto galeri tidak ditemukan',
            ], 404);
        }

        if ($galeri->foto) {
            Storage::disk('public')->delete($galeri->foto);
        }

        $galeri->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Foto galeri berhasil dihapus',
        ], 200);
    }

    private function normalizeInput(Request $request): void
    {
        if ($request->has('category') && ! $request->has('kategori')) {
            $request->merge(['kategori' => $request->input('category')]);
        }
    }
}
