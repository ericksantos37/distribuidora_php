<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:200'],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'volume_ml' => ['required', 'integer', 'between:1,1000000'],
            'units_per_package' => ['sometimes', 'required', 'integer', 'between:1,10000'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,99999999.99'],
            // Deixe vazio se o produto não estiver em promoção.
            'promotional_price' => ['nullable', 'numeric', 'decimal:0,2', 'between:0.01,99999999.99', 'lt:price'],
            'stock' => ['sometimes', 'required', 'integer', 'between:0,1000000000'],
            'is_alcoholic' => ['sometimes', 'required', 'boolean'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }
}
