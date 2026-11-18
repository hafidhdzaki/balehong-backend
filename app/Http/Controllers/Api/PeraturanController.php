<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PeraturanResource;
use App\Models\Peraturan;
use Illuminate\Http\Request;

class PeraturanController extends Controller
{
    public function index()
    {
        $peraturan = Peraturan::all();

        return response()->json([
            'status' => 'success',
            'data' => PeraturanResource::collection($peraturan),
        ], 200);
    }

    public function show($id)
    {
        $peraturan = Peraturan::find($id);

        if (! $peraturan) {
            return response()->json([
                'status' => 'error',
                'message' => 'Peraturan tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => new PeraturanResource($peraturan),
        ], 200);
    }

    public function store(Request $request)
    {
        $this->normalizeInput($request);

        $validated = $request->validate([
            'judul' => 'nullable|string|max:255',
            'deskripsi' => 'required|string',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $peraturan = Peraturan::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Peraturan berhasil ditambahkan',
            'data' => new PeraturanResource($peraturan),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $peraturan = Peraturan::find($id);

        if (! $peraturan) {
            return response()->json([
                'status' => 'error',
                'message' => 'Peraturan tidak ditemukan',
            ], 404);
        }

        $this->normalizeInput($request);

        $validated = $request->validate([
            'judul' => 'sometimes|nullable|string|max:255',
            'deskripsi' => 'sometimes|required|string',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $peraturan->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Peraturan berhasil diperbarui',
            'data' => new PeraturanResource($peraturan),
        ], 200);
    }

    public function destroy($id)
    {
        $peraturan = Peraturan::find($id);

        if (! $peraturan) {
            return response()->json([
                'status' => 'error',
                'message' => 'Peraturan tidak ditemukan',
            ], 404);
        }

        $peraturan->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Peraturan berhasil dihapus',
        ], 200);
    }

    private function normalizeInput(Request $request): void
    {
        if ($request->has('title') && ! $request->has('judul')) {
            $request->merge(['judul' => $request->input('title')]);
        }
        if ($request->has('description') && ! $request->has('deskripsi')) {
            $request->merge(['deskripsi' => $request->input('description')]);
        }
    }
}
