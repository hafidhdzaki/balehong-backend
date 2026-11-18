<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\KamarResource;
use App\Models\Fasilitas;
use App\Models\Kamar;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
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
        if (! $request->hasFile('gambar')) {
            if ($request->hasFile('images')) {
                $request->files->set('gambar', $request->file('images'));
            } elseif ($request->hasFile('image')) {
                $request->files->set('gambar', $request->file('image'));
            }
        }

        $files = $request->file('gambar');

        if ($files instanceof UploadedFile) {
            $request->files->set('gambar', [$files]);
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

    private function storeFiles(array $files): array
    {
        $stored = [];

        foreach ($files as $index => $file) {
            $stored[] = [
                'path' => $file->store('kamar', 'public'),
                'urutan' => $index,
            ];
        }

        return $stored;
    }

    private function syncGambarKamar(Kamar $kamar, array $stored, int $coverIndex): void
    {
        foreach ($stored as $index => $item) {
            $kamar->gambarKamar()->create([
                'path' => $item['path'],
                'is_cover' => $index === $coverIndex,
                'urutan' => $item['urutan'],
            ]);
        }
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
