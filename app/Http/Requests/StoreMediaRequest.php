<?php

namespace App\Http\Requests;

use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi untuk POST /api/media (tambah) dan PATCH /api/media/{media} (ubah).
 * POST  : field utama wajib diisi (required).
 * PATCH : semua field opsional (sometimes), cukup kirim field yang ingin diubah.
 * Studio/negara asal/pengarang hanya diterima untuk tipe pemiliknya (anime/drama/manga).
 */
class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Saat PATCH hanya mengubah `type`, judul lama ikut divalidasi
     * supaya tidak bentrok dengan media lain yang judul + tipenya sama.
     */
    protected function prepareForValidation(): void
    {
        $media = $this->route('media');

        if ($media && $this->has('type') && ! $this->has('title')) {
            $this->merge(['title' => $media->title]);
        }
    }

    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH');
        $required = $isPatch ? 'sometimes' : 'required';

        // Saat PATCH, $media berisi data lama (Route Model Binding). Saat POST, null.
        $media = $this->route('media');
        $type = $this->input('type', $media?->type);

        $rules = [
            'type' => [$required, Rule::in(['anime', 'drama', 'manga'])],
            'title' => [
                $required,
                'string',
                'max:255',
                // Tidak boleh duplikat untuk tipe yang sama. ignore() agar data yang sedang diedit tidak dianggap duplikat
                Rule::unique('media', 'title')->where('type', $type)->ignore($media?->id),
            ],
            'synopsis' => 'nullable|string|max:2000',
            'release_year' => "bail|$required|integer|min:1900|max:" . (date('Y') + 1),
            'genres' => 'nullable|array|max:5',
            'genres.*' => 'string|max:30',
            'rating' => 'nullable|numeric|min:0|max:10',
            'total_units' => "$required|integer|min:1|max:5000",
        ];

        // Data khusus tipe (studio/country/author) wajib diisi saat POST,
        // atau saat PATCH mengganti tipe (misalnya anime -> manga, maka pengarang wajib dikirim).
        $typeChanged = $isPatch && $this->has('type') && $type !== $media?->type;
        $mustFill = ! $isPatch || $typeChanged;

        foreach (Media::DETAIL_FIELDS as $ownerType => $field) {
            $rules[$field] = $type === $ownerType
                // filled: boleh tidak dikirim, tapi kalau dikirim tidak boleh kosong
                ? [$mustFill ? 'required' : 'filled', 'string', 'max:100']
                // Kolom milik tipe lain tidak boleh dikirim, contoh: studio untuk manga
                : ['prohibited'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Tipe media wajib diisi',
            'type.in' => 'Tipe media hanya boleh anime, drama, atau manga',
            'title.required' => 'Judul media wajib diisi',
            'title.unique' => 'Judul ini sudah ada untuk tipe yang sama',
            'release_year.required' => 'Tahun rilis wajib diisi',
            'release_year.integer' => 'Tahun rilis harus berupa angka',
            'release_year.min' => 'Tahun rilis minimal 1900',
            'release_year.max' => 'Tahun rilis maksimal :max',
            'genres.array' => 'Genre harus berupa array, contoh: ["Action", "Drama"]',
            'genres.max' => 'Genre maksimal 5',
            'rating.numeric' => 'Rating harus berupa angka',
            'rating.min' => 'Rating minimal 0',
            'rating.max' => 'Rating maksimal 10',
            'total_units.required' => 'Jumlah episode/chapter wajib diisi',
            'total_units.integer' => 'Jumlah episode/chapter harus berupa angka',
            'total_units.max' => 'Jumlah episode/chapter maksimal 5000',
            'total_units.min' => 'Jumlah episode/chapter minimal 1',
            'studio.required' => 'Studio wajib diisi untuk anime',
            'studio.filled' => 'Studio tidak boleh kosong',
            'studio.prohibited' => 'Studio hanya untuk tipe anime',
            'country.required' => 'Negara asal wajib diisi untuk drama',
            'country.filled' => 'Negara asal tidak boleh kosong',
            'country.prohibited' => 'Negara asal hanya untuk tipe drama',
            'author.required' => 'Pengarang wajib diisi untuk manga',
            'author.filled' => 'Pengarang tidak boleh kosong',
            'author.prohibited' => 'Pengarang hanya untuk tipe manga',
        ];
    }
}
