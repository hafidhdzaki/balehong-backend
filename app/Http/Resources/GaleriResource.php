<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class GaleriResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $url = $this->foto ? Storage::disk('public')->url($this->foto) : null;

        return [
            'id' => $this->id,
            'foto' => $this->foto,
            'foto_url' => $url,
            'url' => $url,
            'src' => $url,
            'kategori' => $this->kategori,
            'category' => $this->kategori,
            'alt' => 'Foto Galeri '.($this->kategori ?? ''),
            'width' => $this->width,
            'height' => $this->height,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
