<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProfilBrandResource;
use App\Models\ProfilBrand;
use Illuminate\Http\Request;

class ProfilBrandController extends Controller
{
    public function index()
    {
        $profil = ProfilBrand::first();

        return response()->json([
            'status' => 'success',
            'data' => $profil ? new ProfilBrandResource($profil) : null,
        ], 200);
    }

    public function update(Request $request, $id)
    {
        $profil = ProfilBrand::find($id);

        if (! $profil) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data profil tidak ditemukan',
            ], 404);
        }

        return $this->performUpdate($request, $profil);
    }

    public function updateDefault(Request $request)
    {
        $profil = ProfilBrand::first();

        if (! $profil) {
            $profil = ProfilBrand::create([
                'nama_brand' => 'Bale Hong',
                'no_telp' => '0882236361771',
                'alamat' => 'Bantul, Yogyakarta',
            ]);
        }

        return $this->performUpdate($request, $profil);
    }

    private function performUpdate(Request $request, ProfilBrand $profil)
    {
        $this->normalizeInput($request);

        $validated = $request->validate([
            'nama_brand' => 'sometimes|required|string|max:255',
            'hero_title' => 'nullable|string|max:255',
            'hero_description' => 'nullable|string',
            'cerita_title' => 'nullable|string|max:255',
            'cerita_description' => 'nullable|string',
            'no_telp' => 'sometimes|required|string|max:20',
            'alamat' => 'sometimes|required|string',
            'maps_url' => 'nullable|url:http,https|max:500',
            'instagram' => 'nullable|url:http,https|max:255',
            'tiktok' => 'nullable|url:http,https|max:255',
            'video_1' => 'nullable|url:http,https|max:500',
            'video_2' => 'nullable|url:http,https|max:500',
            'video_3' => 'nullable|url:http,https|max:500',
            'visi' => 'nullable|string',
            'misi' => 'nullable|string',
        ]);

        $validated['id_admin'] = $request->user()->id;

        $profil->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Profil brand berhasil diperbarui',
            'data' => new ProfilBrandResource($profil),
        ], 200);
    }

    private function normalizeInput(Request $request): void
    {
        if ($request->has('address') && ! $request->has('alamat')) {
            $request->merge(['alamat' => $request->input('address')]);
        }
        if ($request->has('mapsUrl') && ! $request->has('maps_url')) {
            $request->merge(['maps_url' => $request->input('mapsUrl')]);
        }
        if ($request->has('phone') && ! $request->has('no_telp')) {
            $request->merge(['no_telp' => $request->input('phone')]);
        }

        if ($request->filled('no_telp')) {
            $phone = (string) $request->input('no_telp');
            if (str_contains($phone, 'http') || str_contains($phone, 'wa.me')) {
                $clean = preg_replace('/[^0-9]/', '', $phone);
                if (! empty($clean)) {
                    $request->merge(['no_telp' => substr($clean, 0, 20)]);
                }
            }
        }

        if ($request->has('contacts') && is_array($request->input('contacts'))) {
            foreach ($request->input('contacts') as $item) {
                $name = strtolower($item['name'] ?? '');
                $url = $item['url'] ?? '';
                if (str_contains($name, 'whatsapp') || str_contains($name, 'wa')) {
                    $clean = preg_replace('/[^0-9]/', '', $url);
                    if ($clean) {
                        $request->merge(['no_telp' => substr($clean, 0, 20)]);
                    }
                } elseif (str_contains($name, 'instagram')) {
                    $request->merge(['instagram' => $url]);
                } elseif (str_contains($name, 'tiktok')) {
                    $request->merge(['tiktok' => $url]);
                }
            }
        }

        if ($request->has('sections') && is_array($request->input('sections'))) {
            foreach ($request->input('sections') as $section) {
                $secId = strtolower($section['id'] ?? $section['name'] ?? '');
                if (str_contains($secId, 'home')) {
                    if (isset($section['title'])) {
                        $request->merge(['hero_title' => $section['title']]);
                    }
                    if (isset($section['description'])) {
                        $request->merge(['hero_description' => $section['description']]);
                    }
                } elseif (str_contains($secId, 'about')) {
                    if (isset($section['title'])) {
                        $request->merge(['cerita_title' => $section['title']]);
                    }
                    if (isset($section['description'])) {
                        $request->merge(['cerita_description' => $section['description']]);
                    }
                } elseif (str_contains($secId, 'vision') || str_contains($secId, 'visi')) {
                    if (isset($section['title'])) {
                        $request->merge(['visi' => $section['title']]);
                    }
                    if (isset($section['description'])) {
                        $request->merge(['misi' => $section['description']]);
                    }
                }
            }
        }
    }
}
