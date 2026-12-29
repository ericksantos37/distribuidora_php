<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SuggestProductsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // O que a pessoa digitou até agora, por exemplo: cer.
            'search' => ['required', 'string', 'max:100'],
            // Slug da categoria, para sugerir só dentro dela.
            'category' => ['nullable', 'string', 'max:255'],
        ];
    }
}
