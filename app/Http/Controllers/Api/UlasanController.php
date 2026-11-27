<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UlasanResource;
use App\Models\Ulasan;
use Illuminate\Http\Request;

class UlasanController extends Controller
{
    public function index(Request $request)
    {
        $query = Ulasan::where('status', 'publish')->latest();

        $shouldPaginate = $request->boolean('paginate') || $request->has('page') || $request->has('per_page') || $request->has('perPage');

        if ($shouldPaginate) {
            $perPage = (int) ($request->query('per_page') ?? $request->query('perPage', 10));
            $perPage = max(1, min($perPage, 100));

            $paginator = $query->paginate($perPage);

            return response()->json([
                'status' => 'success',
                'data' => UlasanResource::collection($paginator->items()),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'currentPage' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'perPage' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                    'lastPage' => $paginator->lastPage(),
                ],
            ], 200);
        }

        return response()->json([
            'status' => 'success',
            'data' => UlasanResource::collection($query->get()),
        ], 200);
    }

    public function indexAdmin()
    {
        $ulasan = Ulasan::latest()->get();

        return response()->json([
            'status' => 'success',
            'data' => UlasanResource::collection($ulasan),
        ], 200);
    }

    public function store(Request $request)
    {
        if ($request->has('name') && ! $request->has('nama_pengunjung')) {
            $request->merge(['nama_pengunjung' => $request->input('name')]);
        }
        if ($request->has('content') && ! $request->has('teks')) {
            $request->merge(['teks' => $request->input('content')]);
        }
        if ($request->boolean('isAnonymous')) {
            $request->merge(['nama_pengunjung' => 'Anonim']);
        }

        $validated = $request->validate([
            'nama_pengunjung' => 'nullable|string|max:100',
            'rating' => 'required|integer|min:1|max:5',
            'teks' => 'required|string|max:1000',
        ]);

        $nama = trim((string) ($validated['nama_pengunjung'] ?? ''));
        $validated['nama_pengunjung'] = $nama !== '' ? $nama : 'Anonim';
        $validated['status'] = 'publish';

        $ulasan = Ulasan::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Ulasan berhasil dikirim',
            'data' => new UlasanResource($ulasan),
        ], 201);
    }

    public function updateStatus(Request $request, $id)
    {
        $ulasan = Ulasan::find($id);

        if (! $ulasan) {
            return response()->json([
                'status' => 'error',
                'message' => 'Ulasan tidak ditemukan',
            ], 404);
        }

        if ($request->has('isArchived')) {
            $request->merge(['status' => $request->boolean('isArchived') ? 'arsip' : 'publish']);
        }
        if ($request->has('is_archived')) {
            $request->merge(['status' => $request->boolean('is_archived') ? 'arsip' : 'publish']);
        }

        $validated = $request->validate([
            'status' => 'required|in:publish,arsip',
        ]);

        $ulasan->update([
            'status' => $validated['status'],
            'id_admin' => $request->user()->id,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Status ulasan berhasil diperbarui',
            'data' => new UlasanResource($ulasan),
        ], 200);
    }

    public function destroy($id)
    {
        $ulasan = Ulasan::find($id);

        if (! $ulasan) {
            return response()->json([
                'status' => 'error',
                'message' => 'Ulasan tidak ditemukan',
            ], 404);
        }

        $ulasan->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Ulasan berhasil dihapus',
        ], 200);
    }
}
