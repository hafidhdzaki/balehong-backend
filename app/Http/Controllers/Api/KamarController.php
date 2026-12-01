<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\KamarResource;
use App\Models\Fasilitas;
use App\Models\Kamar;
use App\Support\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'kapasitas' => 'required|integer|min:1|max:100',
            'harga_harian' => 'required|numeric|min:0|max:9999999999',
            'harga_mingguan' => 'required|numeric|min:0|max:9999999999',
            'harga_bulanan' => 'required|numeric|min:0|max:9999999999',
            'gambar' => 'required|array|min:1',
            'gambar.*' => 'image|mimes:jpeg,png,jpg,webp|max:10240',
            'cover_index' => 'nullable|integer|min:0',
            'link_booking' => 'nullable|url:http,https|max:500',
            'link_traveloka' => 'nullable|url:http,https|max:500',
            'link_agoda' => 'nullable|url:http,https|max:500',
            'link_tiketcom' => 'nullable|url:http,https|max:500',
            'fasilitas_ids' => 'nullable|array',
            'fasilitas_ids.*' => 'exists:fasilitas,id',
            'fasilitas_labels' => 'nullable|array|max:50',
            'fasilitas_labels.*' => 'string|max:255',
        ]);

        $adminId = $request->user()->id;
        $files = array_values($request->file('gambar'));
        $coverIndex = $this->resolveCoverIndex($request, count($files));

        unset($validated['gambar'], $validated['cover_index']);

        $fasilitasIds = $validated['fasilitas_ids'] ?? [];
        $fasilitasLabels = $validated['fasilitas_labels'] ?? [];
        unset($validated['fasilitas_ids'], $validated['fasilitas_labels']);

        $validated['id_admin'] = $adminId;
        $validated['slug'] = Kamar::generateUniqueSlug($validated['nama_kamar']);

        // File ditulis lebih dulu agar path-nya diketahui; jika DB gagal, file dibersihkan lagi.
        $stored = $this->storeFiles($files);
        $validated['gambar'] = $stored[$coverIndex]['path'];

        try {
            $kamar = DB::transaction(function () use ($validated, $stored, $coverIndex, $fasilitasIds, $fasilitasLabels, $adminId) {
                $kamar = Kamar::create($validated);
                $this->syncGambarKamar($kamar, $stored, $coverIndex);

                $ids = $this->resolveFasilitasIds($fasilitasIds, $fasilitasLabels, $adminId);
                if ($ids !== []) {
                    $kamar->fasilitas()->sync($this->pivotData($ids, $adminId));
                }

                return $kamar;
            });
        } catch (\Throwable $e) {
            $this->deleteFiles(array_column($stored, 'path'));
            throw $e;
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
            'kapasitas' => 'sometimes|required|integer|min:1|max:100',
            'harga_harian' => 'sometimes|required|numeric|min:0|max:9999999999',
            'harga_mingguan' => 'sometimes|required|numeric|min:0|max:9999999999',
            'harga_bulanan' => 'sometimes|required|numeric|min:0|max:9999999999',
            'gambar' => 'sometimes|array|min:1',
            'gambar.*' => 'image|mimes:jpeg,png,jpg,webp|max:10240',
            'cover_index' => 'nullable|integer|min:0',
            'link_booking' => 'sometimes|nullable|url:http,https|max:500',
            'link_traveloka' => 'sometimes|nullable|url:http,https|max:500',
            'link_agoda' => 'sometimes|nullable|url:http,https|max:500',
            'link_tiketcom' => 'sometimes|nullable|url:http,https|max:500',
            'fasilitas_ids' => 'nullable|array',
            'fasilitas_ids.*' => 'exists:fasilitas,id',
            'fasilitas_labels' => 'nullable|array|max:50',
            'fasilitas_labels.*' => 'string|max:255',
        ]);

        $adminId = $request->user()->id;
        $hasGambar = $request->hasFile('gambar');
        $files = $hasGambar ? array_values($request->file('gambar')) : [];

        unset($validated['gambar'], $validated['cover_index']);

        $hasFasilitas = $request->has('fasilitas_ids') || $request->has('fasilitas_labels');
        $fasilitasIds = is_array($validated['fasilitas_ids'] ?? null) ? $validated['fasilitas_ids'] : [];
        $fasilitasLabels = $validated['fasilitas_labels'] ?? [];
        unset($validated['fasilitas_ids'], $validated['fasilitas_labels']);

        $validated['id_admin'] = $adminId;

        $stored = [];
        $coverIndex = 0;
        if ($hasGambar) {
            $coverIndex = $this->resolveCoverIndex($request, count($files));
            $stored = $this->storeFiles($files);
            $validated['gambar'] = $stored[$coverIndex]['path'];
        }

        $oldPaths = [];

        try {
            DB::transaction(function () use ($kamar, $validated, $hasGambar, $stored, $coverIndex, $hasFasilitas, $fasilitasIds, $fasilitasLabels, $adminId, &$oldPaths) {
                if ($hasGambar) {
                    $oldPaths = $this->collectGambarPaths($kamar);
                    $kamar->gambarKamar()->delete();
                }

                $kamar->update($validated);

                if ($hasGambar) {
                    $this->syncGambarKamar($kamar, $stored, $coverIndex);
                }

                if ($hasFasilitas) {
                    $ids = $this->resolveFasilitasIds($fasilitasIds, $fasilitasLabels, $adminId);
                    $kamar->fasilitas()->sync($this->pivotData($ids, $adminId));
                }
            });
        } catch (\Throwable $e) {
            $this->deleteFiles(array_column($stored, 'path'));
            throw $e;
        }

        // File lama baru dihapus setelah transaksi berhasil.
        $this->deleteFiles($oldPaths);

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

        $paths = [];

        DB::transaction(function () use ($kamar, &$paths) {
            $paths = $this->collectGambarPaths($kamar);
            $kamar->gambarKamar()->delete();
            $kamar->fasilitas()->detach();
            $kamar->delete();
        });

        $this->deleteFiles($paths);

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
        // Kamar selalu harus punya tepat satu sampul: jika belum ada baris sampul (mis. kamar lama
        // yang hanya punya kolom `gambar`), gambar baru otomatis menjadi sampul.
        $wantsCover = $request->boolean('is_cover') || ! $hasExistingCover;
        $coverIndex = $request->has('cover_index')
            ? $this->resolveCoverIndex($request, count($files))
            : ($wantsCover ? 0 : null);

        $stored = $this->storeFiles($files, $startUrutan);

        try {
            $created = DB::transaction(function () use ($kamar, $stored, $coverIndex) {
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

                return $created;
            });
        } catch (\Throwable $e) {
            $this->deleteFiles(array_column($stored, 'path'));
            throw $e;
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

        // Invarian: kamar harus selalu punya minimal satu gambar (kolom kamar.gambar NOT NULL).
        // Untuk mengganti gambar, unggah yang baru lebih dulu lalu hapus yang lama.
        if ($kamar->gambarKamar()->count() <= 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar harus memiliki minimal satu gambar. Unggah gambar pengganti sebelum menghapus gambar ini.',
            ], 422);
        }

        $path = $gambar->path;

        DB::transaction(function () use ($kamar, $gambar) {
            $wasCover = $gambar->is_cover || ($kamar->gambar === $gambar->path);
            $gambar->delete();

            if ($wasCover) {
                $nextCover = $kamar->gambarKamar()->orderBy('urutan')->first();
                if ($nextCover) {
                    $nextCover->update(['is_cover' => true]);
                    $kamar->update(['gambar' => $nextCover->path]);
                }
            }
        });

        // File fisik dihapus setelah transaksi berhasil.
        $this->deleteFiles([$path]);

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

        DB::transaction(function () use ($kamar, $gambar) {
            $kamar->gambarKamar()->update(['is_cover' => false]);
            $gambar->update(['is_cover' => true]);
            $kamar->update(['gambar' => $gambar->path]);
        });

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
            // Tidak ada tulis-DB di sini (dipanggil sebelum validasi). Nama fasilitas baru
            // dibuat oleh resolveFasilitasIds() di dalam transaksi, setelah validasi lolos.
            $raw = $request->input('facilities');
            $ids = [];
            $labels = [];
            if (is_array($raw)) {
                foreach ($raw as $item) {
                    if (is_numeric($item)) {
                        $ids[] = (int) $item;
                    } elseif (is_array($item) && isset($item['id']) && is_numeric($item['id'])) {
                        $ids[] = (int) $item['id'];
                    } elseif (is_string($item) && trim($item) !== '') {
                        $labels[] = trim($item);
                    } elseif (is_array($item) && isset($item['label']) && is_string($item['label']) && trim($item['label']) !== '') {
                        $labels[] = trim($item['label']);
                    }
                }
            }
            $request->merge([
                'fasilitas_ids' => $ids,
                'fasilitas_labels' => array_values(array_unique($labels)),
            ]);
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
            $result = ImageStorage::storePublic($file, 'kamar');
            $stored[] = [
                'path' => $result['path'],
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

    /**
     * Semua path file milik kamar (baris gambar_kamar + kolom lama kamar.gambar), unik dan tidak kosong.
     *
     * @return list<string>
     */
    private function collectGambarPaths(Kamar $kamar): array
    {
        $paths = $kamar->gambarKamar()->pluck('path')->all();

        if ($kamar->gambar) {
            $paths[] = $kamar->gambar;
        }

        return array_values(array_unique(array_filter($paths)));
    }

    /**
     * @param  list<string|null>  $paths
     */
    private function deleteFiles(array $paths): void
    {
        foreach (array_filter($paths) as $path) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Gabungkan id fasilitas yang dikirim dengan fasilitas dari nama (dibuat bila belum ada).
     * Harus dipanggil di dalam transaksi.
     *
     * @param  list<int|string>  $ids
     * @param  list<string>  $labels
     * @return list<int>
     */
    private function resolveFasilitasIds(array $ids, array $labels, int $adminId): array
    {
        $resolved = array_map('intval', $ids);

        foreach ($labels as $label) {
            $slug = Str::slug($label);
            if ($slug === '') {
                continue;
            }

            $fasilitas = Fasilitas::firstOrCreate(
                ['slug' => $slug, 'kategori' => 'Kamar'],
                ['nama_fasilitas' => $label, 'id_admin' => $adminId]
            );
            $resolved[] = $fasilitas->id;
        }

        return array_values(array_unique($resolved));
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, array{id_admin: int}>
     */
    private function pivotData(array $ids, int $adminId): array
    {
        $data = [];
        foreach ($ids as $id) {
            $data[$id] = ['id_admin' => $adminId];
        }

        return $data;
    }
}
