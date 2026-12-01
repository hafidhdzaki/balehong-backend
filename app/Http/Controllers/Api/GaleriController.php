<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GaleriResource;
use App\Models\Galeri;
use App\Support\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class GaleriController extends Controller
{
    /** Kategori yang dipakai frontend (lib/api/gallery.ts: GALLERY_API_VALUE). */
    private const KATEGORI = ['Kamar', 'Fasilitas', 'Suasana', 'Pengunjung'];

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
            'kategori' => ['required', 'string', Rule::in(self::KATEGORI)],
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

            $stored = ImageStorage::storePublic($file, 'galeri');
            $validated['foto'] = $stored['path'];
            $validated['width'] = $stored['width'];
            $validated['height'] = $stored['height'];
        }

        $validated['id_admin'] = $adminId;

        try {
            $galeri = Galeri::create($validated);
        } catch (\Throwable $e) {
            if (! empty($validated['foto'])) {
                Storage::disk('public')->delete($validated['foto']);
            }
            throw $e;
        }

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
            'kategori' => ['sometimes', 'required', 'string', Rule::in(self::KATEGORI)],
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

            $stored = ImageStorage::storePublic($file, 'galeri');
            $validated['foto'] = $stored['path'];
            $validated['width'] = $stored['width'];
            $validated['height'] = $stored['height'];
        }

        $validated['id_admin'] = $request->user()->id;

        $oldFoto = $galeri->foto;

        try {
            $galeri->update($validated);
        } catch (\Throwable $e) {
            if ($request->hasFile('foto') && ! empty($validated['foto'])) {
                Storage::disk('public')->delete($validated['foto']);
            }
            throw $e;
        }

        // File lama baru dihapus setelah baris berhasil diperbarui.
        if ($request->hasFile('foto') && $oldFoto) {
            Storage::disk('public')->delete($oldFoto);
        }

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
