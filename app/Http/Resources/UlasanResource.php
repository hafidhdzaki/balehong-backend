<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UlasanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_pengunjung' => $this->nama_pengunjung,
            'name' => $this->nama_pengunjung,
            'author' => $this->nama_pengunjung === 'Anonim' ? null : $this->nama_pengunjung,
            'rating' => (int) $this->rating,
            'teks' => $this->teks,
            'content' => $this->teks,
            'text' => $this->teks,
            'status' => $this->status,
            'is_archived' => $this->status === 'arsip',
            'isArchived' => $this->status === 'arsip',
            'created_at' => $this->created_at,
            'createdAt' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
