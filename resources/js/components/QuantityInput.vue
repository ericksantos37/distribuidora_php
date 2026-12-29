<script setup>
import { MAX_QUANTITY } from '../composables/useCart';

defineProps({
    label: { type: String, default: 'Quantidade' },
});

const quantity = defineModel({ type: Number, required: true });

const clamp = (value) => Math.min(Math.max(Math.trunc(value) || 1, 1), MAX_QUANTITY);

function onChange(event) {
    quantity.value = clamp(Number(event.target.value));
    event.target.value = quantity.value; // corrige o campo se o valor digitado era inválido
}
</script>

<template>
    <div class="inline-flex h-12 items-stretch overflow-hidden rounded-md border border-field">
        <button type="button" class="w-12 text-xl hover:bg-surface disabled:text-faint" :aria-label="`Diminuir: ${label}`" :disabled="quantity <= 1" @click="quantity = clamp(quantity - 1)">−</button>
        <input
            type="number"
            inputmode="numeric"
            min="1"
            :max="MAX_QUANTITY"
            :aria-label="label"
            :value="quantity"
            class="w-16 [appearance:textfield] text-center font-semibold tabular-nums [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
            @change="onChange"
        />
        <button type="button" class="w-12 text-xl hover:bg-surface disabled:text-faint" :aria-label="`Aumentar: ${label}`" :disabled="quantity >= MAX_QUANTITY" @click="quantity = clamp(quantity + 1)">+</button>
    </div>
</template>
