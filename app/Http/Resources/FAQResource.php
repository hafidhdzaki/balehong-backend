<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FAQResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pertanyaan' => $this->pertanyaan,
            'question' => $this->pertanyaan,
            'jawaban' => $this->jawaban,
            'answer' => $this->jawaban,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
