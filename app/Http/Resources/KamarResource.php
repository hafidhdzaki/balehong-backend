<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class KamarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $coverUrl = $this->gambar ? Storage::disk('public')->url($this->gambar) : null;

        $gambarKamarList = $this->relationLoaded('gambarKamar')
            ? $this->gambarKamar->map(fn ($gambar) => [
                'id' => $gambar->id,
                'path' => $gambar->path,
                'url' => Storage::disk('public')->url($gambar->path),
                'is_cover' => (bool) $gambar->is_cover,
                'urutan' => $gambar->urutan,
            ])->values()
            : null;

        $imagesUrls = $this->relationLoaded('gambarKamar') && $this->gambarKamar->isNotEmpty()
            ? $this->gambarKamar->map(fn ($g) => Storage::disk('public')->url($g->path))->values()
            : ($coverUrl ? [$coverUrl] : []);

        return [
            'id' => $this->id,
            'nama_kamar' => $this->nama_kamar,
            'name' => $this->nama_kamar,
            'slug' => $this->slug,
            'deskripsi' => $this->deskripsi,
            'description' => $this->deskripsi,
            'jenis_kasur' => $this->jenis_kasur,
            'bed_type' => $this->jenis_kasur,
            'bedType' => $this->jenis_kasur,
            'status' => $this->status,
            'available' => $this->status === 'available',
            'is_available' => $this->status === 'available',
            'luas' => $this->luas,
            'kapasitas' => (int) $this->kapasitas,
            'capacity' => (int) $this->kapasitas,
            'harga_harian' => (float) $this->harga_harian,
            'harga_mingguan' => (float) $this->harga_mingguan,
            'harga_bulanan' => (float) $this->harga_bulanan,
            'price_per_day' => (float) $this->harga_harian,
            'pricePerDay' => (float) $this->harga_harian,
            'price_per_week' => (float) $this->harga_mingguan,
            'pricePerWeek' => (float) $this->harga_mingguan,
            'price_per_month' => (float) $this->harga_bulanan,
            'pricePerMonth' => (float) $this->harga_bulanan,
            'prices' => [
                'daily' => (float) $this->harga_harian,
                'weekly' => (float) $this->harga_mingguan,
                'monthly' => (float) $this->harga_bulanan,
            ],
            'link_booking' => $this->link_booking,
            'link_traveloka' => $this->link_traveloka,
            'link_agoda' => $this->link_agoda,
            'link_tiketcom' => $this->link_tiketcom,
            'booking_links' => [
                'traveloka' => $this->link_traveloka,
                'agoda' => $this->link_agoda,
                'tiketcom' => $this->link_tiketcom,
            ],
            'bookingLinks' => [
                'traveloka' => $this->link_traveloka,
                'agoda' => $this->link_agoda,
                'tiketcom' => $this->link_tiketcom,
            ],
            'gambar' => $this->gambar,
            'gambar_url' => $coverUrl,
            'image' => $coverUrl,
            'images' => $imagesUrls,
            'gambar_kamar' => $this->whenLoaded('gambarKamar', fn () => $gambarKamarList),
            'fasilitas' => $this->whenLoaded('fasilitas', fn () => FasilitasResource::collection($this->fasilitas)),
            'facilities' => $this->whenLoaded('fasilitas', fn () => $this->fasilitas->pluck('nama_fasilitas')->values()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
