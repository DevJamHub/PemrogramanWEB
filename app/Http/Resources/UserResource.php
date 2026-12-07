<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Format JSON untuk pengguna. Password dan remember_token tidak pernah ikut keluar.
 * Dipakai untuk data akun sendiri (register, login, /api/me) dan daftar kolektor di Creator Studio.
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,

            // Email & role hanya untuk data akun sendiri. Saat pengguna tampil sebagai
            // kolektor di Creator Studio (ada data pivot), email tidak dibagikan ke creator.
            $this->mergeUnless($this->resource->relationLoaded('pivot'), [
                'email' => $this->email,
                'role' => $this->role,
            ]),

            // Hanya muncul kalau query memakai withCount('media')
            'collection_count' => $this->whenCounted('media'),

            // Progres pengguna ini, saat ditampilkan dari sisi media (GET /api/studio/media/{media})
            'progress' => $this->whenPivotLoaded('media_user', fn () => (int) $this->pivot->progress),
        ];
    }
}
