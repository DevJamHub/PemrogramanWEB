<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    // "media" sudah bentuk jamak, jadi nama tabel ditulis eksplisit agar tidak salah tebak
    protected $table = 'media';

    /**
     * Kolom khusus milik tiap tipe, sama seperti property tambahan di class turunan Modul 3:
     * Anime punya studio, Drama punya negara asal, Manga punya pengarang.
     */
    public const DETAIL_FIELDS = [
        'anime' => 'studio',
        'drama' => 'country',
        'manga' => 'author',
    ];

    protected $fillable = [
        'type',
        'title',
        'synopsis',
        'release_year',
        'genres',
        'rating',
        'total_units',
        'studio',
        'country',
        'author',
    ];

    // Casting: kolom JSON genres otomatis jadi array PHP, dan sebaliknya
    protected $casts = [
        'genres' => 'array',
        'rating' => 'float',
        'release_year' => 'integer',
        'total_units' => 'integer',
    ];

    /**
     * Event "saving" dijalankan setiap kali media disimpan (create maupun update).
     * Kolom milik tipe lain dikosongkan, jadi manga tidak mungkin punya studio.
     * Contoh: PATCH mengganti type anime -> manga, maka studio lama otomatis jadi null.
     */
    protected static function booted(): void
    {
        static::saving(function (Media $media) {
            foreach (self::DETAIL_FIELDS as $type => $field) {
                if ($media->type !== $type) {
                    $media->{$field} = null;
                }
            }
        });
    }

    /**
     * Relasi many-to-many: satu media bisa dikoleksi banyak pengguna.
     * withPivot('progress') agar kolom progress di tabel media_user ikut terbaca.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('progress')
            ->withTimestamps();
    }

    /**
     * Accessor: satuan progres. Manga dihitung per chapter, anime/drama per episode.
     * Dipanggil dengan $media->unit_label (sama seperti getUnitLabel() di Modul 3).
     */
    protected function unitLabel(): Attribute
    {
        return Attribute::get(fn () => $this->type === 'manga' ? 'chapter' : 'episode');
    }

    /**
     * Status tonton/baca berdasarkan progres (sama seperti CollectionItem::getStatus() di Modul 3).
     */
    public function statusFor(int $progress): string
    {
        if ($progress <= 0) {
            return 'Belum mulai';
        }

        return $progress >= $this->total_units ? 'Selesai' : 'Sedang berjalan';
    }

    /**
     * Query scope: cari berdasarkan judul. Dipakai: Media::search('attack')
     */
    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        return $keyword
            ? $query->where('title', 'like', '%' . $keyword . '%')
            : $query;
    }

    /**
     * Query scope: filter berdasarkan tipe. Dipakai: Media::ofType('manga')
     */
    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return $type
            ? $query->where('type', $type)
            : $query;
    }
}
