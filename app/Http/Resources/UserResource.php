<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Format JSON untuk pengguna. Password dan remember_token tidak pernah ikut keluar.
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,

            // Hanya muncul kalau query memakai withCount('media')
            'collection_count' => $this->whenCounted('media'),

            // Progres pengguna ini, saat ditampilkan dari sisi media (GET /api/media/{media})
            'progress' => $this->whenPivotLoaded('media_user', fn () => (int) $this->pivot->progress),

            // Koleksi pengguna, hanya muncul kalau relasi media di-load
            'collection' => MediaResource::collection($this->whenLoaded('media')),
        ];
    }
}
