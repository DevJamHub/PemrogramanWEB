<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCollectionRequest;
use App\Http\Requests\UpdateProgressRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

/**
 * Custom action di luar CRUD standar: mengubah RELASI media <-> pengguna
 * (isi tabel pivot media_user), bukan membuat/menghapus data Media-nya.
 *
 * Modul 4: /api/users/{user}/collection -> siapa pun bisa mengubah koleksi orang lain.
 * Modul 5: /api/me/collection           -> pemilik koleksi diambil dari token JWT ($request->user()).
 */
class CollectionController extends Controller
{
    /**
     * GET /api/me/collection
     * Daftar koleksi pengguna yang login beserta progresnya.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $collection = $user->media()->orderByPivot('created_at')->get();

        return MediaResource::collection($collection)->additional([
            'user' => ['id' => $user->id, 'name' => $user->name],
        ]);
    }

    /**
     * POST /api/me/collection   body: { "media_id": 1 }
     * Menambahkan media ke koleksi dengan attach().
     */
    public function store(AddToCollectionRequest $request)
    {
        $user = $request->user();
        $mediaId = $request->validated('media_id');

        // Error handling: media yang sama tidak boleh masuk dua kali -> 409 Conflict
        if ($user->media()->wherePivot('media_id', $mediaId)->exists()) {
            return response()->json([
                'message' => 'Media sudah ada di koleksi Anda',
            ], 409);
        }

        try {
            $user->media()->attach($mediaId); // menambah 1 baris di tabel media_user
        } catch (UniqueConstraintViolationException) {
            // Jaga-jaga race condition: dua request bersamaan sama-sama lolos pengecekan di atas,
            // tapi unique index (media_id, user_id) di database menolak baris kedua.
            return response()->json([
                'message' => 'Media sudah ada di koleksi Anda',
            ], 409);
        }

        return response()->json([
            'message' => 'Media berhasil ditambahkan ke koleksi',
            'data' => new MediaResource($user->media()->find($mediaId)),
        ], 201);
    }

    /**
     * PATCH /api/me/collection/{media}   body: { "progress": 12 }
     * Mengubah progres tonton/baca dengan updateExistingPivot().
     */
    public function update(UpdateProgressRequest $request, Media $media)
    {
        $user = $request->user();

        if (! $user->media()->wherePivot('media_id', $media->id)->exists()) {
            return response()->json([
                'message' => 'Media ini tidak ada di koleksi Anda',
            ], 404);
        }

        $user->media()->updateExistingPivot($media->id, [
            'progress' => $request->validated('progress'),
        ]);

        return response()->json([
            'message' => 'Progres berhasil diperbarui',
            'data' => new MediaResource($user->media()->find($media->id)),
        ]);
    }

    /**
     * DELETE /api/me/collection/{media}
     * Menghapus media dari koleksi dengan detach(). Data Media-nya sendiri tetap ada.
     */
    public function destroy(Request $request, Media $media)
    {
        // detach() mengembalikan jumlah baris pivot yang terhapus
        $deleted = $request->user()->media()->detach($media->id);

        if ($deleted === 0) {
            return response()->json([
                'message' => 'Media ini tidak ada di koleksi Anda',
            ], 404);
        }

        return response()->json(['message' => 'Media berhasil dihapus dari koleksi']);
    }
}
