<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Regras de telefone e endereço, usadas no cadastro e na edição da conta. */
trait ValidatesDeliveryInfo
{
    private const STATES = [
        'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
        'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
    ];

    protected function deliveryInfoRules(): array
    {
        return [
            // Com DDD, por exemplo: (11) 98765-4321.
            'phone' => ['nullable', 'string', 'regex:/^[1-9]\d{9,10}$/'],
            // CEP, por exemplo: 01310-100.
            'zip_code' => ['nullable', 'string', 'regex:/^\d{8}$/'],
            'street' => ['nullable', 'string', 'max:255'],
            // Aceita texto, por exemplo: 120 ou S/N.
            'number' => ['nullable', 'string', 'max:20'],
            'complement' => ['nullable', 'string', 'max:100'],
            'neighborhood' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            // Sigla do estado, por exemplo: SP.
            'state' => ['nullable', 'string', Rule::in(self::STATES)],
        ];
    }

    /** Aceita telefone e CEP com ou sem máscara e guarda só os números. */
    protected function normalizeDeliveryInfo(): void
    {
        $normalized = [];

        if (is_string($this->input('phone'))) {
            $phone = preg_replace('/\D/', '', $this->input('phone'));
            // Remove o código do Brasil (+55), se vier junto.
            $normalized['phone'] = preg_replace('/^55(?=\d{10,11}$)/', '', $phone);
        }

        if (is_string($this->input('zip_code'))) {
            $normalized['zip_code'] = preg_replace('/\D/', '', $this->input('zip_code'));
        }

        if (is_string($this->input('state'))) {
            $normalized['state'] = Str::upper($this->input('state'));
        }

        // Se não sobrou nada (ex.: "abc"), mantém o original para a validação recusar.
        $this->merge(array_filter($normalized, fn (string $value) => $value !== ''));
    }
}
