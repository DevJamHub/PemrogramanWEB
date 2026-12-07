<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi update progres tonton/baca di koleksi.
 * Batas maksimal progres = jumlah episode/chapter media tersebut.
 */
class UpdateProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Media dari URL (Route Model Binding): /api/users/{user}/collection/{media}
        $max = $this->route('media')?->total_units ?? 0;

        return [
            'progress' => "required|integer|min:0|max:$max",
        ];
    }

    public function messages(): array
    {
        return [
            'progress.required' => 'Progres wajib diisi',
            'progress.integer' => 'Progres harus berupa angka',
            'progress.min' => 'Progres tidak boleh negatif',
            'progress.max' => 'Progres melebihi jumlah episode/chapter (maksimal :max)',
        ];
    }
}
