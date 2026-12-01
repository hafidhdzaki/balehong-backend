<?php

namespace App\Http\Resources;

use App\Models\ProfilBrand;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProfilBrandResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $extractTiktokId = function (?string $val): ?string {
            if (! $val) {
                return null;
            }
            if (preg_match('/(?:video\/|v\/|embed\/player\/v1\/|p\/)?(\d{15,25})/', $val, $matches)) {
                return $matches[1];
            }

            return $val;
        };

        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $this->no_telp);
        $waUrl = $cleanPhone ? 'https://wa.me/'.$cleanPhone : null;

        $heroImage = $this->hero_image ?: ProfilBrand::DEFAULT_HERO_IMAGE;
        $ceritaImage = $this->cerita_image ?: ProfilBrand::DEFAULT_CERITA_IMAGE;
        $heroImageUrl = Storage::disk('public')->url($heroImage);
        $ceritaImageUrl = Storage::disk('public')->url($ceritaImage);

        return [
            'id' => $this->id,
            'nama_brand' => $this->nama_brand,
            'name' => $this->nama_brand,
            'hero_title' => $this->hero_title,
            'hero_description' => $this->hero_description,
            'hero_image' => $heroImage,
            'hero_image_url' => $heroImageUrl,
            'cerita_title' => $this->cerita_title,
            'cerita_description' => $this->cerita_description,
            'cerita_image' => $ceritaImage,
            'cerita_image_url' => $ceritaImageUrl,
            'visi' => $this->visi,
            'misi' => $this->misi,
            'no_telp' => $this->no_telp,
            'phone' => $this->no_telp,
            'whatsapp_url' => $waUrl,
            'alamat' => $this->alamat,
            'address' => $this->alamat,
            'maps_url' => $this->maps_url,
            'mapsUrl' => $this->maps_url,
            'instagram' => $this->instagram,
            'tiktok' => $this->tiktok,
            'video_1' => $this->video_1,
            'video_2' => $this->video_2,
            'video_3' => $this->video_3,
            'videos' => array_values(array_filter([$this->video_1, $this->video_2, $this->video_3])),
            'tiktok_video_ids' => array_values(array_filter([
                $extractTiktokId($this->video_1),
                $extractTiktokId($this->video_2),
                $extractTiktokId($this->video_3),
            ])),
            'sections' => [
                [
                    'id' => 'home',
                    'name' => 'Home',
                    'title' => $this->hero_title ?? '',
                    'description' => $this->hero_description ?? '',
                    'image' => $heroImageUrl,
                ],
                [
                    'id' => 'about',
                    'name' => 'About Bale Hong',
                    'title' => $this->cerita_title ?? '',
                    'description' => $this->cerita_description ?? '',
                    'image' => $ceritaImageUrl,
                ],
                [
                    'id' => 'vision',
                    'name' => 'Our Vision',
                    'title' => $this->visi ?? '',
                    'description' => $this->misi ?? '',
                ],
            ],
            'contacts' => [
                [
                    'id' => 'con-1',
                    'name' => 'WhatsApp',
                    'url' => $waUrl ?? 'https://wa.me/620000000000',
                    'number' => $this->no_telp,
                ],
                [
                    'id' => 'con-2',
                    'name' => 'Instagram',
                    'url' => $this->instagram ?? 'https://instagram.com/balehong.stay',
                ],
                [
                    'id' => 'con-3',
                    'name' => 'TikTok',
                    'url' => $this->tiktok ?? 'https://tiktok.com/@balehong.stay',
                ],
            ],
            'location' => [
                'address' => $this->alamat,
                'alamat' => $this->alamat,
                'mapsUrl' => $this->maps_url,
                'maps_url' => $this->maps_url,
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
