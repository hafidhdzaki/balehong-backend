<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FAQResource;
use App\Models\FAQ;
use Illuminate\Http\Request;

class FAQController extends Controller
{
    public function index()
    {
        $faq = FAQ::all();

        return response()->json([
            'status' => 'success',
            'data' => FAQResource::collection($faq),
        ], 200);
    }

    public function show($id)
    {
        $faq = FAQ::find($id);

        if (! $faq) {
            return response()->json([
                'status' => 'error',
                'message' => 'FAQ tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => new FAQResource($faq),
        ], 200);
    }

    public function store(Request $request)
    {
        $this->normalizeInput($request);

        $validated = $request->validate([
            'pertanyaan' => 'required|string|max:255',
            'jawaban' => 'required|string',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $faq = FAQ::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'FAQ ditambahkan',
            'data' => new FAQResource($faq),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $faq = FAQ::find($id);

        if (! $faq) {
            return response()->json([
                'status' => 'error',
                'message' => 'FAQ tidak ditemukan',
            ], 404);
        }

        $this->normalizeInput($request);

        $validated = $request->validate([
            'pertanyaan' => 'sometimes|required|string|max:255',
            'jawaban' => 'sometimes|required|string',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $faq->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'FAQ berhasil diperbarui',
            'data' => new FAQResource($faq),
        ], 200);
    }

    public function destroy($id)
    {
        $faq = FAQ::find($id);

        if (! $faq) {
            return response()->json([
                'status' => 'error',
                'message' => 'FAQ tidak ditemukan',
            ], 404);
        }

        $faq->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'FAQ berhasil dihapus',
        ], 200);
    }

    private function normalizeInput(Request $request): void
    {
        if ($request->has('question') && ! $request->has('pertanyaan')) {
            $request->merge(['pertanyaan' => $request->input('question')]);
        }
        if ($request->has('answer') && ! $request->has('jawaban')) {
            $request->merge(['jawaban' => $request->input('answer')]);
        }
    }
}
