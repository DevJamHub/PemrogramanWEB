<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;

/**
 * Data pengguna (hanya baca). Pengguna dibuat lewat seeder,
 * karena fitur register/login baru dibuat di Modul 5.
 */
class UserController extends Controller
{
    /**
     * GET /api/users
     */
    public function index()
    {
        $users = User::withCount('media')->orderBy('id')->paginate(10);

        return UserResource::collection($users);
    }

    /**
     * GET /api/users/{user}
     * Menampilkan pengguna beserta koleksi medianya (eager loading relasi media).
     */
    public function show(User $user)
    {
        $user->load('media')->loadCount('media');

        return new UserResource($user);
    }
}
