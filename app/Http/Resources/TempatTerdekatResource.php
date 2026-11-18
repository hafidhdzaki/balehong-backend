<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TempatTerdekatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_tempat' => $this->nama_tempat,
            'name' => $this->nama_tempat,
            'jarak' => $this->jarak,
            'distance' => $this->jarak,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
