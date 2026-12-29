<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ListAdminProductsRequest extends ListProductsRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'status' => ['nullable', Rule::in(['active', 'inactive', 'out_of_stock'])],
        ];
    }
}
