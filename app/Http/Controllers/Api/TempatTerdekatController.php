<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TempatTerdekatResource;
use App\Models\TempatTerdekat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TempatTerdekatController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'data' => TempatTerdekatResource::collection(TempatTerdekat::all()),
        ], 200);
    }

    public function show($id)
    {
        $tempat = TempatTerdekat::find($id);

        if (! $tempat) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data tempat terdekat tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => new TempatTerdekatResource($tempat),
        ], 200);
    }

    public function store(Request $request)
    {
        $this->normalizeInput($request);

        $validated = $request->validate([
            'nama_tempat' => 'required|string|max:255',
            'jarak' => 'required|string|max:255',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $tempat = TempatTerdekat::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Tempat terdekat berhasil ditambahkan',
            'data' => new TempatTerdekatResource($tempat),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $tempat = TempatTerdekat::find($id);

        if (! $tempat) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data tempat terdekat tidak ditemukan',
            ], 404);
        }

        $this->normalizeInput($request);

        $validated = $request->validate([
            'nama_tempat' => 'sometimes|required|string|max:255',
            'jarak' => 'sometimes|required|string|max:255',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $tempat->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Data tempat terdekat berhasil diperbarui',
            'data' => new TempatTerdekatResource($tempat),
        ], 200);
    }

    public function destroy($id)
    {
        $tempat = TempatTerdekat::find($id);

        if (! $tempat) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data tempat terdekat tidak ditemukan',
            ], 404);
        }

        $tempat->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Data tempat terdekat berhasil dihapus',
        ], 200);
    }

    public function bulkSync(Request $request)
    {
        $items = $request->all();
        if (isset($items['places']) && is_array($items['places'])) {
            $items = $items['places'];
        } elseif (isset($items['data']) && is_array($items['data'])) {
            $items = $items['data'];
        }

        if (! is_array($items)) {
            return response()->json(['status' => 'error', 'message' => 'Format data tidak valid'], 422);
        }

        foreach ($items as $item) {
            if (! is_array($item)) {
                return response()->json(['status' => 'error', 'message' => 'Format data tidak valid'], 422);
            }

            $name = trim((string) ($item['nama_tempat'] ?? $item['name'] ?? ''));
            $distance = trim((string) ($item['jarak'] ?? $item['distance'] ?? ''));

            if (mb_strlen($name) > 255 || mb_strlen($distance) > 255) {
                return response()->json(['status' => 'error', 'message' => 'Nama tempat dan jarak maksimal 255 karakter'], 422);
            }
        }

        $adminId = $request->user()->id;

        $saved = DB::transaction(function () use ($items, $adminId) {
            $keepIds = [];
            $saved = [];

            foreach ($items as $item) {
                $name = trim((string) ($item['nama_tempat'] ?? $item['name'] ?? ''));
                $distance = trim((string) ($item['jarak'] ?? $item['distance'] ?? ''));
                if ($name === '' || $distance === '') {
                    continue;
                }
                $id = $item['id'] ?? null;

                $existing = is_numeric($id) ? TempatTerdekat::find($id) : null;

                if ($existing) {
                    $existing->update([
                        'nama_tempat' => $name,
                        'jarak' => $distance,
                        'id_admin' => $adminId,
                    ]);
                    $keepIds[] = $existing->id;
                    $saved[] = $existing;
                } else {
                    $created = TempatTerdekat::create([
                        'nama_tempat' => $name,
                        'jarak' => $distance,
                        'id_admin' => $adminId,
                    ]);
                    $keepIds[] = $created->id;
                    $saved[] = $created;
                }
            }

            TempatTerdekat::query()
                ->when($keepIds !== [], fn ($q) => $q->whereNotIn('id', $keepIds))
                ->delete();

            return $saved;
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Tempat terdekat berhasil disinkronkan',
            'data' => TempatTerdekatResource::collection(collect($saved)),
        ], 200);
    }

    private function normalizeInput(Request $request): void
    {
        if ($request->has('name') && ! $request->has('nama_tempat')) {
            $request->merge(['nama_tempat' => $request->input('name')]);
        }
        if ($request->has('distance') && ! $request->has('jarak')) {
            $request->merge(['jarak' => $request->input('distance')]);
        }
    }
}
