<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Todos os campos são opcionais: só o que for enviado é alterado. */
class UpdateProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'name' => ['sometimes', 'required', 'string', 'max:200'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'volume_ml' => ['sometimes', 'required', 'integer', 'between:1,1000000'],
            'units_per_package' => ['sometimes', 'required', 'integer', 'between:1,10000'],
            'price' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'between:0.01,99999999.99'],
            // Envie null para encerrar a promoção.
            'promotional_price' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'between:0.01,99999999.99'],
            'stock' => ['sometimes', 'required', 'integer', 'between:0,1000000000'],
            'is_alcoholic' => ['sometimes', 'required', 'boolean'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    /**
     * Compara com o valor salvo quando só um dos dois preços é enviado.
     *
     * @return list<Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $product = $this->route('product');
            $price = $this->input('price', $product->price);
            $promotionalPrice = $this->input('promotional_price', $product->promotional_price);

            if ($promotionalPrice !== null && (float) $promotionalPrice >= (float) $price) {
                $validator->errors()->add('promotional_price', 'O preço promocional deve ser menor que o preço normal.');
            }
        }];
    }
}
