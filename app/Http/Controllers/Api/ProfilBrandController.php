<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProfilBrandResource;
use App\Models\ProfilBrand;
use App\Support\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
        return $this->performUpdate($request, ProfilBrand::first());
    }

    private function performUpdate(Request $request, ?ProfilBrand $profil)
    {
        $this->normalizeInput($request);

        $validated = $request->validate([
            'nama_brand' => 'sometimes|required|string|max:255',
            'hero_title' => 'nullable|string|max:255',
            'hero_description' => 'nullable|string',
            'hero_image' => 'sometimes|required|image|mimes:jpeg,png,jpg,webp|max:10240',
            'cerita_title' => 'nullable|string|max:255',
            'cerita_description' => 'nullable|string',
            'cerita_image' => 'sometimes|required|image|mimes:jpeg,png,jpg,webp|max:10240',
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

        $newPaths = [];
        foreach (['hero_image', 'cerita_image'] as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                if (@getimagesize($file->getRealPath()) === false) {
                    $this->cleanupPaths($newPaths);

                    return response()->json([
                        'status' => 'error',
                        'message' => 'Berkas gambar tidak valid',
                    ], 422);
                }

                $stored = ImageStorage::storePublic($file, 'profil');
                $validated[$field] = $stored['path'];
                $newPaths[$field] = $stored['path'];
            }
        }

        $validated['id_admin'] = $request->user()->id;

        $oldPaths = [];
        if ($profil) {
            foreach (array_keys($newPaths) as $field) {
                if ($profil->{$field}) {
                    $oldPaths[] = $profil->{$field};
                }
            }
        }

        try {
            $profil = DB::transaction(function () use ($profil, $validated) {
                if (! $profil) {
                    return ProfilBrand::create(array_merge([
                        'nama_brand' => 'Bale Hong',
                        'no_telp' => '0882236361771',
                        'alamat' => 'Bantul, Yogyakarta',
                        'hero_image' => ProfilBrand::DEFAULT_HERO_IMAGE,
                        'cerita_image' => ProfilBrand::DEFAULT_CERITA_IMAGE,
                    ], $validated));
                }

                $profil->update($validated);

                return $profil->fresh();
            });
        } catch (\Throwable $e) {
            $this->cleanupPaths($newPaths);
            throw $e;
        }

        foreach ($oldPaths as $oldPath) {
            if (! in_array($oldPath, $newPaths, true) && ! ProfilBrand::isDefaultImage($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Profil brand berhasil diperbarui',
            'data' => new ProfilBrandResource($profil),
        ], 200);
    }

    /**
     * @param  array<string, string>  $paths
     */
    private function cleanupPaths(array $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk('public')->delete($path);
        }
    }

    private function normalizeInput(Request $request): void
    {
        $this->normalizeImageFieldAlias($request, 'hero_image', ['heroImage', 'home_image', 'homeImage']);
        $this->normalizeImageFieldAlias($request, 'cerita_image', ['ceritaImage', 'about_image', 'aboutImage']);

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
                if (! is_array($item)) {
                    continue;
                }
                $name = strtolower((string) ($item['name'] ?? ''));
                $url = (string) ($item['url'] ?? '');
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
                if (! is_array($section)) {
                    continue;
                }
                $secId = strtolower((string) ($section['id'] ?? $section['name'] ?? ''));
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

    /**
     * @param  list<string>  $aliases
     */
    private function normalizeImageFieldAlias(Request $request, string $target, array $aliases): void
    {
        if (! $request->hasFile($target)) {
            foreach ($aliases as $alias) {
                if ($request->hasFile($alias)) {
                    $request->files->set($target, $request->file($alias));
                    try {
                        $ref = new \ReflectionProperty($request, 'convertedFiles');
                        $ref->setAccessible(true);
                        $ref->setValue($request, null);
                    } catch (\Throwable) {
                        // Abaikan jika properti tidak bisa diakses.
                    }

                    return;
                }
            }
        }

        if (! $request->exists($target)) {
            foreach ($aliases as $alias) {
                if ($request->exists($alias)) {
                    $request->merge([$target => $request->input($alias)]);

                    return;
                }
            }
        }
    }
}
