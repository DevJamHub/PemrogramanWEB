<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;

/**
 * Katalog media untuk publik (tanpa login), hanya baca.
 * Tambah, ubah, hapus, dan upload poster pindah ke Creator Studio (StudioMediaController).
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
            ->with('creator')                     // eager loading pemilik media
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
     * Daftar siapa saja yang mengoleksi tidak ditampilkan ke publik, cukup jumlahnya.
     * Daftar lengkapnya hanya bisa dilihat pemilik media di Creator Studio.
     */
    public function show(Media $media)
    {
        $media->load('creator')->loadCount('users');

        return new MediaResource($media);
    }
}
