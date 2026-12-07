<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UploadPosterRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Creator Studio: CRUD media + upload poster, khusus role creator.
 *
 * Semua pengecekan akses ada di routes/api.php, jadi controller ini tidak perlu if-else:
 * - auth:api            -> wajib login (401)
 * - role:creator        -> wajib role creator (403)
 * - can:manage,media    -> media harus milik creator yang login (403), lihat MediaPolicy
 */
class StudioMediaController extends Controller
{
    /**
     * GET /api/studio/media
     * Hanya media milik creator yang sedang login. Query opsional: ?search=, ?type=
     */
    public function index(Request $request)
    {
        $media = $request->user()->createdMedia()
            ->search($request->query('search'))
            ->ofType($request->query('type'))
            ->withCount('users')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /**
     * POST /api/studio/media
     * Validasi sama dengan Modul 4 (StoreMediaRequest).
     * creator_id otomatis terisi id creator yang login karena dibuat lewat relasi createdMedia().
     */
    public function store(StoreMediaRequest $request)
    {
        $media = $request->user()->createdMedia()->create($request->validated());

        return (new MediaResource($media->load('creator')))
            ->additional(['message' => 'Media berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /api/studio/media/{media}
     * Detail media milik sendiri + daftar pengguna yang mengoleksi beserta progresnya.
     */
    public function show(Media $media)
    {
        $media->load(['creator', 'users'])->loadCount('users');

        return new MediaResource($media);
    }

    /**
     * PATCH /api/studio/media/{media}
     * Hanya field yang dikirim yang diubah (rule sometimes di StoreMediaRequest).
     */
    public function update(StoreMediaRequest $request, Media $media)
    {
        $media->update($request->validated());

        return (new MediaResource($media->load('creator')))
            ->additional(['message' => 'Media berhasil diperbarui']);
    }

    /**
     * DELETE /api/studio/media/{media}
     * Baris pivot media_user ikut terhapus (cascade), file poster ikut terhapus (event deleted di Model).
     */
    public function destroy(Media $media)
    {
        $media->delete();

        return response()->json(['message' => 'Media berhasil dihapus']);
    }

    /**
     * POST /api/studio/media/{media}/poster
     * Body form-data: poster = <file gambar>. Kalau sudah ada poster, poster lama diganti dan file lamanya dihapus.
     */
    public function uploadPoster(UploadPosterRequest $request, Media $media)
    {
        $oldPoster = $media->poster_path;

        // store(): simpan ke storage/app/public/posters dengan nama acak buatan Laravel,
        // bukan nama asli dari pengguna (mencegah nama file bentrok atau berbahaya).
        $media->poster_path = $request->file('poster')->store('posters', 'public');
        $media->save();

        if ($oldPoster) {
            Storage::disk('public')->delete($oldPoster);
        }

        return (new MediaResource($media->load('creator')))
            ->additional(['message' => 'Poster berhasil diunggah']);
    }
}
