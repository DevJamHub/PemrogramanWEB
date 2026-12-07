<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi upload poster: POST /api/studio/media/{media}/poster
 * Body: form-data, key "poster" bertipe File.
 */
class UploadPosterRequest extends FormRequest
{
    public const MAX_KB = 2048; // 2 MB

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // mimes memeriksa ISI file, bukan hanya ekstensinya:
            // file teks yang di-rename jadi .png tetap ditolak.
            // max untuk file dihitung dalam kilobyte.
            'poster' => 'required|file|mimes:jpg,jpeg,png,webp|max:' . self::MAX_KB,
        ];
    }

    public function messages(): array
    {
        return [
            'poster.required' => 'File poster wajib diunggah (form-data, key "poster", tipe File)',
            'poster.file' => 'Poster harus berupa file',
            'poster.uploaded' => 'Poster gagal diunggah, kemungkinan ukurannya melebihi batas server',
            'poster.mimes' => 'Poster harus berupa gambar JPG, JPEG, PNG, atau WEBP',
            'poster.max' => 'Ukuran poster maksimal 2 MB',
        ];
    }
}
