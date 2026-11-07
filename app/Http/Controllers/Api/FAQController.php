<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FAQ;
use Illuminate\Http\Request;

class FAQController extends Controller
{
    public function index(){
        $faq = FAQ::all();

        return response()->json([
            'status' => 'success',
            'data' => $faq
        ], 200);
    }

    public function show($id) {
        $faq = FAQ::find($id);

        if (! $faq){
            return response()->json([
                'status' => 'error',
                'message' => 'FAQ tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $faq
        ], 200);
    }

    public function store(Request $request){
        $validated = $request->validate([
            'pertanyaan' => 'required|string|max:255',
            'jawaban' => 'required|string',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $faq = FAQ::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'FAQ ditambahkan',
            'data' => $faq
        ], 201);
    }

    public function update(Request $request, $id){
        $faq = FAQ::find($id);

        if (! $faq){
            return response()->json([
                'status' => 'error',
                'message' => 'FAQ tidak ditemukan'
            ], 404);
        }

        $validated = $request->validate([
            'pertanyaan' => 'sometimes|required|string|max:255',
            'jawaban' => 'sometimes|required|string',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $faq->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'FAQ diperbarui',
            'data' => $faq
        ], 200);
    }

    public function destroy($id){
        $faq = FAQ::find($id);

        if (! $faq) {
            return response()->json([
                'status' => 'error',
                'message' => 'FAQ tidak ditemukan'
            ], 404);
        }

        $faq->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'FAQ dihapus'
        ], 200);
    }
}
