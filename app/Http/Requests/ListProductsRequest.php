<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListProductsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // Parte do nome ou da marca. Ignora acentos e maiúsculas.
            'search' => ['nullable', 'string', 'max:100'],
            // Slug da categoria, por exemplo: cervejas.
            'category' => ['nullable', 'string', 'max:255'],
            // Use 1 para listar só os produtos em promoção.
            'on_sale' => ['nullable', 'boolean'],
            // Só estes produtos. Usado pelo carrinho para buscar preço e estoque atuais.
            'ids' => ['nullable', 'array', 'max:50'],
            'ids.*' => ['integer'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ];
    }
}
