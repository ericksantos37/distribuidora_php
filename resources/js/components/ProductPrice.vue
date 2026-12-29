<script setup>
import { currentPrice, formatPrice } from '../utils/price';

defineProps({
    product: { type: Object, required: true },
});
</script>

<template>
    <p class="flex flex-wrap items-baseline gap-x-2 tabular-nums">
        <s v-if="product.promotional_price" class="text-sm text-muted">
            <span class="sr-only">Preço normal: </span>{{ formatPrice(product.price) }}
        </s>
        <strong class="text-2xl leading-tight font-bold">
            <span v-if="product.promotional_price" class="sr-only">Preço promocional: </span>{{ formatPrice(currentPrice(product)) }}
        </strong>
    </p>
</template>
