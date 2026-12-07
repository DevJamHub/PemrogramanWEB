<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Format JSON untuk satu media. Semua response media lewat class ini,
 * jadi formatnya selalu konsisten.
 */
class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'synopsis' => $this->synopsis,
            'release_year' => $this->release_year,
            'genres' => $this->genres ?? [],
            'rating' => $this->rating,
            'total_units' => $this->total_units,
            'unit_label' => $this->unit_label,

            // Data khusus tipe: hanya muncul untuk tipe pemiliknya.
            // Mirip override getDetail() di Modul 3 (Anime menambah Studio, Manga menambah Pengarang).
            'studio' => $this->when($this->type === 'anime', $this->studio),
            'country' => $this->when($this->type === 'drama', $this->country),
            'author' => $this->when($this->type === 'manga', $this->author),

            // URL publik poster (accessor di Model Media), null kalau belum diunggah
            'poster_url' => $this->poster_url,

            // Pemilik media, hanya muncul kalau relasi creator di-load. Email creator tidak ditampilkan.
            'creator' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ]),

            // Hanya muncul kalau query memakai withCount('users')
            'collectors_count' => $this->whenCounted('users'),

            // Hanya muncul kalau relasi users di-load, yaitu di Creator Studio: GET /api/studio/media/{media}
            'collected_by' => UserResource::collection($this->whenLoaded('users')),

            // Hanya muncul kalau media ini diambil lewat relasi koleksi (ada data pivot media_user)
            'collection' => $this->whenPivotLoaded('media_user', function () {
                $progress = (int) $this->pivot->progress;

                return [
                    'progress' => $progress,
                    'progress_label' => sprintf(
                        '%s %d/%d (%d%%)',
                        ucfirst($this->unit_label),
                        $progress,
                        $this->total_units,
                        $this->total_units > 0 ? round($progress / $this->total_units * 100) : 0
                    ),
                    'status' => $this->statusFor($progress),
                    'added_at' => $this->pivot->created_at,
                ];
            }),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
