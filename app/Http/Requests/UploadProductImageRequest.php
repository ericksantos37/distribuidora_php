<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadProductImageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // JPG, PNG ou WebP de até 2 MB (também o limite padrão de upload do PHP).
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
