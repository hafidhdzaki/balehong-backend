<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\KamarResource;
use App\Models\Fasilitas;
use App\Models\Kamar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KamarController extends Controller
{
    public function index(Request $request)
    {
        $query = Kamar::with(['fasilitas', 'gambarKamar']);

        if ($request->filled('status')) {
            $status = $request->query('status');
            if ($status === 'unavailable') {
                $status = 'not_available';
            }
            $query->where('status', $status);
        } elseif ($request->query('available') === 'true' || $request->query('available') === '1') {
            $query->where('status', 'available');
        }

        return response()->json([
            'status' => 'success',
            'data' => KamarResource::collection($query->get()),
        ], 200);
    }

    public function show($id)
    {
        $kamar = Kamar::with(['fasilitas', 'gambarKamar'])->find($id);

        if (! $kamar) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => new KamarResource($kamar),
        ], 200);
    }

    public function showBySlug($slug)
    {
        $kamar = Kamar::with(['fasilitas', 'gambarKamar'])->where('slug', $slug)->first();

        if (! $kamar) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => new KamarResource($kamar),
        ], 200);
    }

    public function store(Request $request)
    {
        $this->normalizeKamarInput($request);

        $validated = $request->validate([
            'nama_kamar' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'jenis_kasur' => 'nullable|string|max:255',
            'status' => 'nullable|in:available,not_available',
            'luas' => 'nullable|string',
            'kapasitas' => 'required|integer',
            'harga_harian' => 'required|numeric',
            'harga_mingguan' => 'required|numeric',
            'harga_bulanan' => 'required|numeric',
            'gambar' => 'required|array|min:1',
            'gambar.*' => 'image|mimes:jpeg,png,jpg,webp|max:10240',
            'cover_index' => 'nullable|integer|min:0',
            'link_booking' => 'nullable|string|max:500',
            'link_traveloka' => 'nullable|string|max:500',
            'link_agoda' => 'nullable|string|max:500',
            'link_tiketcom' => 'nullable|string|max:500',
            'fasilitas_ids' => 'nullable|array',
            'fasilitas_ids.*' => 'exists:fasilitas,id',
        ]);

        $adminId = $request->user()->id;
        $files = array_values($request->file('gambar'));
        $coverIndex = $this->resolveCoverIndex($request, count($files));
        $stored = $this->storeFiles($files);

        unset($validated['gambar'], $validated['cover_index']);

        $fasilitasIds = $validated['fasilitas_ids'] ?? [];
        unset($validated['fasilitas_ids']);

        $validated['id_admin'] = $adminId;
        $validated['slug'] = Kamar::generateUniqueSlug($request->nama_kamar);
        $validated['gambar'] = $stored[$coverIndex]['path'];

        $kamar = Kamar::create($validated);

        $this->syncGambarKamar($kamar, $stored, $coverIndex);

        if (! empty($fasilitasIds)) {
            $syncData = [];
            foreach ($fasilitasIds as $fasilitasId) {
                $syncData[$fasilitasId] = ['id_admin' => $adminId];
            }
            $kamar->fasilitas()->sync($syncData);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Kamar berhasil ditambahkan',
            'data' => new KamarResource($kamar->load(['fasilitas', 'gambarKamar'])),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $kamar = Kamar::find($id);

        if (! $kamar) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan',
            ], 404);
        }

        $this->normalizeKamarInput($request);

        $validated = $request->validate([
            'nama_kamar' => 'sometimes|required|string|max:255',
            'deskripsi' => 'sometimes|nullable|string',
            'jenis_kasur' => 'sometimes|nullable|string|max:255',
            'status' => 'sometimes|in:available,not_available',
            'luas' => 'sometimes|nullable|string',
            'kapasitas' => 'sometimes|required|integer',
            'harga_harian' => 'sometimes|required|numeric',
            'harga_mingguan' => 'sometimes|required|numeric',
            'harga_bulanan' => 'sometimes|required|numeric',
            'gambar' => 'sometimes|array|min:1',
            'gambar.*' => 'image|mimes:jpeg,png,jpg,webp|max:10240',
            'cover_index' => 'nullable|integer|min:0',
            'link_booking' => 'sometimes|nullable|string|max:500',
            'link_traveloka' => 'sometimes|nullable|string|max:500',
            'link_agoda' => 'sometimes|nullable|string|max:500',
            'link_tiketcom' => 'sometimes|nullable|string|max:500',
            'fasilitas_ids' => 'nullable|array',
            'fasilitas_ids.*' => 'exists:fasilitas,id',
        ]);

        $adminId = $request->user()->id;
        $hasGambar = $request->hasFile('gambar');
        $files = $hasGambar ? array_values($request->file('gambar')) : [];

        unset($validated['gambar'], $validated['cover_index']);

        $hasFasilitas = $request->has('fasilitas_ids');
        $fasilitasIds = $validated['fasilitas_ids'] ?? [];
        unset($validated['fasilitas_ids']);

        $validated['id_admin'] = $adminId;

        if ($hasGambar) {
            $this->deleteGambarKamar($kamar);

            $coverIndex = $this->resolveCoverIndex($request, count($files));
            $stored = $this->storeFiles($files);
            $validated['gambar'] = $stored[$coverIndex]['path'];
        }

        $kamar->update($validated);

        if ($hasGambar) {
            $this->syncGambarKamar($kamar, $stored, $coverIndex);
        }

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
            'data' => new KamarResource($kamar->load(['fasilitas', 'gambarKamar'])),
        ], 200);
    }

    public function destroy($id)
    {
        $kamar = Kamar::find($id);

        if (! $kamar) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan',
            ], 404);
        }

        $this->deleteGambarKamar($kamar);

        $kamar->fasilitas()->detach();
        $kamar->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Kamar berhasil dihapus',
        ], 200);
    }

    public function storeGambar(Request $request, $id)
    {
        $kamar = Kamar::find($id);

        if (! $kamar) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan',
            ], 404);
        }

        $this->normalizeGambarInput($request);

        $request->validate([
            'gambar' => 'required|array|min:1',
            'gambar.*' => 'image|mimes:jpeg,png,jpg,webp|max:10240',
            'is_cover' => 'nullable|boolean',
            'cover_index' => 'nullable|integer|min:0',
        ]);

        $files = array_values($request->file('gambar'));
        $maxUrutan = (int) $kamar->gambarKamar()->max('urutan');
        $hasExistingImages = $kamar->gambarKamar()->exists();
        $startUrutan = $hasExistingImages ? $maxUrutan + 1 : 0;

        $hasExistingCover = $kamar->gambarKamar()->where('is_cover', true)->exists();
        $wantsCover = $request->boolean('is_cover') || (! $hasExistingCover && ! $kamar->gambar);
        $coverIndex = $request->has('cover_index')
            ? $this->resolveCoverIndex($request, count($files))
            : ($wantsCover ? 0 : null);

        $stored = $this->storeFiles($files, $startUrutan);

        if ($coverIndex !== null) {
            $kamar->gambarKamar()->update(['is_cover' => false]);
            $kamar->update(['gambar' => $stored[$coverIndex]['path']]);
        }

        $created = $this->syncGambarKamar($kamar, $stored, $coverIndex);

        if (! $kamar->gambar && count($created) > 0) {
            $first = $kamar->gambarKamar()->orderBy('urutan')->first();
            if ($first) {
                $first->update(['is_cover' => true]);
                $kamar->update(['gambar' => $first->path]);
            }
        }

        $formatted = array_map(function ($gambar) {
            return [
                'id' => $gambar->id,
                'path' => $gambar->path,
                'url' => Storage::disk('public')->url($gambar->path),
                'is_cover' => (bool) $gambar->is_cover,
                'urutan' => $gambar->urutan,
            ];
        }, $created);

        return response()->json([
            'status' => 'success',
            'message' => 'Gambar berhasil ditambahkan',
            'data' => count($formatted) === 1 ? $formatted[0] : $formatted,
            'gambar' => $formatted,
            'kamar' => new KamarResource($kamar->fresh(['fasilitas', 'gambarKamar'])),
        ], 201);
    }

    public function destroyGambar(Request $request, $id, $gid)
    {
        $kamar = Kamar::find($id);

        if (! $kamar) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan',
            ], 404);
        }

        $gambar = $kamar->gambarKamar()->find($gid);

        if (! $gambar) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gambar tidak ditemukan',
            ], 404);
        }

        if ($gambar->path) {
            Storage::disk('public')->delete($gambar->path);
        }

        $wasCover = $gambar->is_cover || ($kamar->gambar === $gambar->path);
        $gambar->delete();

        if ($wasCover) {
            $nextCover = $kamar->gambarKamar()->orderBy('urutan')->first();
            if ($nextCover) {
                $nextCover->update(['is_cover' => true]);
                $kamar->update(['gambar' => $nextCover->path]);
            } else {
                $kamar->update(['gambar' => null]);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Gambar berhasil dihapus',
            'data' => [
                'id' => (int) $gid,
            ],
            'kamar' => new KamarResource($kamar->fresh(['fasilitas', 'gambarKamar'])),
        ], 200);
    }

    public function setCoverGambar(Request $request, $id, $gid)
    {
        $kamar = Kamar::find($id);

        if (! $kamar) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan',
            ], 404);
        }

        $gambar = $kamar->gambarKamar()->find($gid);

        if (! $gambar) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gambar tidak ditemukan',
            ], 404);
        }

        $kamar->gambarKamar()->update(['is_cover' => false]);
        $gambar->update(['is_cover' => true]);
        $kamar->update(['gambar' => $gambar->path]);

        return response()->json([
            'status' => 'success',
            'message' => 'Cover gambar berhasil diatur',
            'data' => [
                'id' => (int) $gid,
                'path' => $gambar->path,
                'url' => Storage::disk('public')->url($gambar->path),
                'is_cover' => true,
            ],
            'kamar' => new KamarResource($kamar->fresh(['fasilitas', 'gambarKamar'])),
        ], 200);
    }

    private function normalizeKamarInput(Request $request): void
    {
        $this->normalizeGambarInput($request);

        if ($request->has('name') && ! $request->has('nama_kamar')) {
            $request->merge(['nama_kamar' => $request->input('name')]);
        }
        if ($request->has('description') && ! $request->has('deskripsi')) {
            $request->merge(['deskripsi' => $request->input('description')]);
        }
        if ($request->has('bedType') && ! $request->has('jenis_kasur')) {
            $request->merge(['jenis_kasur' => $request->input('bedType')]);
        }
        if ($request->has('bed_type') && ! $request->has('jenis_kasur')) {
            $request->merge(['jenis_kasur' => $request->input('bed_type')]);
        }
        if ($request->has('capacity') && ! $request->has('kapasitas')) {
            $request->merge(['kapasitas' => (int) $request->input('capacity')]);
        }
        if ($request->has('pricePerDay') && ! $request->has('harga_harian')) {
            $request->merge(['harga_harian' => $request->input('pricePerDay')]);
        }
        if ($request->has('pricePerWeek') && ! $request->has('harga_mingguan')) {
            $request->merge(['harga_mingguan' => $request->input('pricePerWeek')]);
        }
        if ($request->has('pricePerMonth') && ! $request->has('harga_bulanan')) {
            $request->merge(['harga_bulanan' => $request->input('pricePerMonth')]);
        }
        if ($request->input('status') === 'unavailable') {
            $request->merge(['status' => 'not_available']);
        }
        if ($request->has('bookingLinks') && is_array($request->input('bookingLinks'))) {
            $bl = $request->input('bookingLinks');
            if (isset($bl['traveloka']) && ! $request->has('link_traveloka')) {
                $request->merge(['link_traveloka' => $bl['traveloka']]);
            }
            if (isset($bl['agoda']) && ! $request->has('link_agoda')) {
                $request->merge(['link_agoda' => $bl['agoda']]);
            }
            if (isset($bl['tiketcom']) && ! $request->has('link_tiketcom')) {
                $request->merge(['link_tiketcom' => $bl['tiketcom']]);
            }
        }
        if ($request->has('facilities') && ! $request->has('fasilitas_ids')) {
            $raw = $request->input('facilities');
            $ids = [];
            if (is_array($raw)) {
                foreach ($raw as $item) {
                    if (is_numeric($item)) {
                        $ids[] = (int) $item;
                    } elseif (is_array($item) && isset($item['id']) && is_numeric($item['id'])) {
                        $ids[] = (int) $item['id'];
                    } elseif (is_string($item) && trim($item) !== '') {
                        $label = trim($item);
                        $fac = Fasilitas::firstOrCreate(
                            ['slug' => Str::slug($label)],
                            ['nama_fasilitas' => $label, 'kategori' => 'Kamar', 'id_admin' => $request->user()?->id]
                        );
                        $ids[] = $fac->id;
                    } elseif (is_array($item) && isset($item['label']) && is_string($item['label'])) {
                        $label = trim($item['label']);
                        $fac = Fasilitas::firstOrCreate(
                            ['slug' => Str::slug($label)],
                            ['nama_fasilitas' => $label, 'kategori' => 'Kamar', 'id_admin' => $request->user()?->id]
                        );
                        $ids[] = $fac->id;
                    }
                }
            }
            $request->merge(['fasilitas_ids' => $ids]);
        }
    }

    private function normalizeGambarInput(Request $request): void
    {
        $incomingFiles = null;
        if ($request->hasFile('gambar')) {
            $incomingFiles = $request->file('gambar');
        } elseif ($request->hasFile('images')) {
            $incomingFiles = $request->file('images');
        } elseif ($request->hasFile('image')) {
            $incomingFiles = $request->file('image');
        }

        if ($incomingFiles !== null) {
            if (! is_array($incomingFiles)) {
                $incomingFiles = [$incomingFiles];
            }
            $request->files->set('gambar', $incomingFiles);

            try {
                $ref = new \ReflectionProperty($request, 'convertedFiles');
                $ref->setAccessible(true);
                $ref->setValue($request, null);
            } catch (\Throwable) {
                // Ignore if property is inaccessible
            }
        }
    }

    private function resolveCoverIndex(Request $request, int $total): int
    {
        if ($total === 0) {
            return 0;
        }

        $index = (int) $request->input('cover_index', 0);

        return max(0, min($index, $total - 1));
    }

    private function storeFiles(array $files, int $startUrutan = 0): array
    {
        $stored = [];

        foreach ($files as $index => $file) {
            $stored[] = [
                'path' => $file->store('kamar', 'public'),
                'urutan' => $startUrutan + $index,
            ];
        }

        return $stored;
    }

    private function syncGambarKamar(Kamar $kamar, array $stored, ?int $coverIndex = null): array
    {
        $created = [];

        foreach ($stored as $index => $item) {
            $created[] = $kamar->gambarKamar()->create([
                'path' => $item['path'],
                'is_cover' => $coverIndex !== null && $index === $coverIndex,
                'urutan' => $item['urutan'],
            ]);
        }

        return $created;
    }

    private function deleteGambarKamar(Kamar $kamar): void
    {
        foreach ($kamar->gambarKamar()->get() as $gambar) {
            Storage::disk('public')->delete($gambar->path);
        }

        if ($kamar->gambar) {
            Storage::disk('public')->delete($kamar->gambar);
        }

        $kamar->gambarKamar()->delete();
    }
}
