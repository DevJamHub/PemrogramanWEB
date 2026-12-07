<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_USER = 'user';

    public const ROLE_CREATOR = 'creator';

    /**
     * The attributes that are mass assignable.
     *
     * `role` sengaja TIDAK ada di sini, jadi tidak bisa diisi lewat User::create($request->...).
     * Pengguna tidak bisa menjadikan dirinya creator saat register.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * Nilai default sebelum disimpan, sama dengan default kolom di database.
     * Tanpa ini, response register menampilkan role null karena model belum di-refresh.
     */
    protected $attributes = [
        'role' => self::ROLE_USER,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Cek role, dipakai middleware EnsureUserHasRole: $user->hasRole('creator')
     */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Relasi many-to-many: koleksi media milik pengguna ini.
     * Kebalikan dari Media::users(), tabel pivot-nya sama (media_user).
     */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class)
            ->withPivot('progress')
            ->withTimestamps();
    }

    /**
     * Relasi one-to-many: media yang dibuat creator ini di Creator Studio.
     * Kebalikan dari Media::creator(). Foreign key: media.creator_id
     */
    public function createdMedia(): HasMany
    {
        return $this->hasMany(Media::class, 'creator_id');
    }
}
