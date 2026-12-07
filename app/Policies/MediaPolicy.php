<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Otorisasi berbasis kepemilikan data di Creator Studio.
 *
 * Middleware role:creator hanya memastikan pengguna adalah creator. Policy ini menambah
 * aturan: creator hanya boleh mengelola media MILIKNYA SENDIRI, bukan milik creator lain.
 *
 * Dipakai di route: ->middleware('can:manage,media')
 * Laravel otomatis menemukan policy ini karena namanya MediaPolicy untuk model Media.
 */
class MediaPolicy
{
    public function manage(User $user, Media $media): Response
    {
        return $media->creator_id === $user->id
            ? Response::allow()
            : Response::deny('Media ini milik creator lain. Anda hanya bisa mengelola media milik sendiri');
    }
}
