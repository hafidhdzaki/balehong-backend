<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FasilitasResource;
use App\Models\Fasilitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FasilitasController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'data' => FasilitasResource::collection(Fasilitas::all()),
        ], 200);
    }

    public function store(Request $request)
    {
        $this->normalizeInput($request);

        $validated = $request->validate([
            'nama_fasilitas' => 'required|string|max:255',
            'kategori' => 'nullable|string|max:255',
        ]);

        $validated['kategori'] = $validated['kategori'] ?? 'Umum';
        $validated['id_admin'] = $request->user()->id;
        $validated['slug'] = Str::slug($validated['nama_fasilitas']);

        $fasilitas = Fasilitas::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Fasilitas berhasil ditambahkan',
            'data' => new FasilitasResource($fasilitas),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $fasilitas = Fasilitas::find($id);

        if (! $fasilitas) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fasilitas tidak ditemukan',
            ], 404);
        }

        $this->normalizeInput($request);

        $validated = $request->validate([
            'nama_fasilitas' => 'sometimes|required|string|max:255',
            'kategori' => 'sometimes|nullable|string|max:255',
        ]);

        if (array_key_exists('nama_fasilitas', $validated)) {
            $validated['slug'] = Str::slug($validated['nama_fasilitas']);
        }

        $validated['id_admin'] = $request->user()->id;

        $fasilitas->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Fasilitas berhasil diperbarui',
            'data' => new FasilitasResource($fasilitas),
        ], 200);
    }

    public function destroy($id)
    {
        $fasilitas = Fasilitas::find($id);

        if (! $fasilitas) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fasilitas tidak ditemukan',
            ], 404);
        }

        $fasilitas->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Fasilitas berhasil dihapus',
        ], 200);
    }

    public function bulkSync(Request $request)
    {
        $items = $request->all();
        if (isset($items['facilities']) && is_array($items['facilities'])) {
            $items = $items['facilities'];
        } elseif (isset($items['data']) && is_array($items['data'])) {
            $items = $items['data'];
        }

        if (! is_array($items)) {
            return response()->json(['status' => 'error', 'message' => 'Format data tidak valid'], 422);
        }

        // Validasi seluruh isi dulu: tidak ada yang ditulis bila ada satu item yang tidak valid.
        foreach ($items as $item) {
            if (! is_array($item)) {
                return response()->json(['status' => 'error', 'message' => 'Format data tidak valid'], 422);
            }

            $name = trim((string) ($item['nama_fasilitas'] ?? $item['name'] ?? ''));
            $kategori = $item['kategori'] ?? $item['category'] ?? 'Umum';

            if (mb_strlen($name) > 255) {
                return response()->json(['status' => 'error', 'message' => 'Nama fasilitas maksimal 255 karakter'], 422);
            }
            if (! in_array($kategori, ['Umum', 'Kamar'], true)) {
                return response()->json(['status' => 'error', 'message' => 'Kategori fasilitas tidak valid'], 422);
            }
        }

        $adminId = $request->user()->id;

        $saved = DB::transaction(function () use ($items, $adminId) {
            $keepIds = [];
            $saved = [];

            foreach ($items as $item) {
                $name = trim((string) ($item['nama_fasilitas'] ?? $item['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $id = $item['id'] ?? null;
                $kategori = $item['kategori'] ?? $item['category'] ?? 'Umum';

                $existing = is_numeric($id)
                    ? Fasilitas::where('kategori', $kategori)->find($id)
                    : null;

                if ($existing) {
                    $existing->update([
                        'nama_fasilitas' => $name,
                        'slug' => Str::slug($name),
                        'kategori' => $kategori,
                        'id_admin' => $adminId,
                    ]);
                    $keepIds[] = $existing->id;
                    $saved[] = $existing;
                } else {
                    $created = Fasilitas::create([
                        'nama_fasilitas' => $name,
                        'slug' => Str::slug($name),
                        'kategori' => $kategori,
                        'id_admin' => $adminId,
                    ]);
                    $keepIds[] = $created->id;
                    $saved[] = $created;
                }
            }

            Fasilitas::where('kategori', 'Umum')
                ->when($keepIds !== [], fn ($q) => $q->whereNotIn('id', $keepIds))
                ->delete();

            return $saved;
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Fasilitas berhasil disinkronkan',
            'data' => FasilitasResource::collection(collect($saved)),
        ], 200);
    }

    private function normalizeInput(Request $request): void
    {
        if ($request->has('name') && ! $request->has('nama_fasilitas')) {
            $request->merge(['nama_fasilitas' => $request->input('name')]);
        }
        if ($request->has('category') && ! $request->has('kategori')) {
            $request->merge(['kategori' => $request->input('category')]);
        }
        if (! $request->filled('kategori')) {
            $request->merge(['kategori' => 'Umum']);
        }
    }
}
