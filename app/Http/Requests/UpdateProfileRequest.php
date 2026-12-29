<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesDeliveryInfo;
use Illuminate\Foundation\Http\FormRequest;

/** Só o que for enviado é alterado. */
class UpdateProfileRequest extends FormRequest
{
    use ValidatesDeliveryInfo;

    protected function prepareForValidation(): void
    {
        $this->normalizeDeliveryInfo();
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            ...$this->deliveryInfoRules(),
        ];
    }
}
