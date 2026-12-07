<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;

/**
 * CRUD standar untuk entitas Media (index, show, store, update, destroy).
 */
class MediaController extends Controller
{
    /**
     * GET /api/media
     * Query opsional: ?search=attack (cari judul), ?type=anime|drama|manga, ?page=2
     */
    public function index(Request $request)
    {
        $media = Media::query()
            ->search($request->query('search'))  // query scope di Model Media
            ->ofType($request->query('type'))    // query scope di Model Media
            ->withCount('users')                  // jumlah pengguna yang mengoleksi
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();                  // link halaman berikutnya tetap membawa ?search=

        return MediaResource::collection($media);
    }

    /**
     * GET /api/media/{media}
     * Route Model Binding: Laravel otomatis mencari Media berdasarkan ID di URL (404 jika tidak ada).
     * Eager loading users agar terlihat siapa saja yang mengoleksi media ini.
     */
    public function show(Media $media)
    {
        $media->load('users')->loadCount('users');

        return new MediaResource($media);
    }

    /**
     * POST /api/media
     * Validasi otomatis lewat StoreMediaRequest. Jika gagal -> 422.
     */
    public function store(StoreMediaRequest $request)
    {
        $media = Media::create($request->validated());

        return (new MediaResource($media))
            ->additional(['message' => 'Media berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201); // 201 Created: data baru berhasil dibuat
    }

    /**
     * PATCH /api/media/{media}
     * Hanya field yang dikirim yang diubah (rule sometimes di StoreMediaRequest).
     */
    public function update(StoreMediaRequest $request, Media $media)
    {
        $media->update($request->validated());

        return (new MediaResource($media))
            ->additional(['message' => 'Media berhasil diperbarui']);
    }

    /**
     * DELETE /api/media/{media}
     * Baris di pivot media_user ikut terhapus (cascadeOnDelete di migration).
     */
    public function destroy(Media $media)
    {
        $media->delete();

        return response()->json(['message' => 'Media berhasil dihapus']);
    }
}
