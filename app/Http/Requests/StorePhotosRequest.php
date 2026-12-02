<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePhotosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'photos' => ['required', 'array', 'min:1', 'max:20'],
            'photos.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:5120',
            ],
            'titles' => ['required', 'array', 'min:1', 'max:20'],
            'titles.*' => ['required', 'string', 'max:120'],
            'descriptions' => ['nullable', 'array'],
            'descriptions.*' => ['nullable', 'string', 'max:1000'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'event_date' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $photos = $this->file('photos', []);
                $titles = $this->input('titles', []);

                if (is_array($photos) && is_array($titles) && count($photos) !== count($titles)) {
                    $validator->errors()->add(
                        'titles',
                        'Jumlah judul harus sama dengan jumlah foto yang dipilih.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photos.required' => 'Pilih minimal satu foto untuk diunggah.',
            'photos.max' => 'Maksimal 20 foto sekali unggah.',
            'photos.*.image' => 'File harus berupa gambar.',
            'photos.*.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'photos.*.mimetypes' => 'Format foto harus JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran tiap foto maksimal 5 MB.',
            'titles.*.required' => 'Judul foto wajib diisi.',
            'titles.*.max' => 'Judul foto maksimal 120 karakter.',
            'event_date.before_or_equal' => 'Tanggal kegiatan tidak boleh melewati hari ini.',
        ];
    }
}
