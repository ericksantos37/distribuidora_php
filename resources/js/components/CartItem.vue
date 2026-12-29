<script setup>
import { currentPrice, formatPrice } from '../utils/price';
import QuantityInput from './QuantityInput.vue';

defineProps({
    item: { type: Object, required: true },
    product: { type: Object, default: null }, // nulo se o produto saiu do catálogo
    error: { type: String, default: '' },
});
defineEmits(['quantity', 'remove']);
</script>

<template>
    <li class="flex gap-4 border-b border-line py-5">
        <img
            :src="product?.image_url ?? '/images/sem-foto.svg'"
            alt=""
            width="600"
            height="600"
            class="size-20 shrink-0 rounded-md bg-[#f1f3f5] object-contain sm:size-28"
        />
        <div class="flex min-w-0 flex-1 flex-col gap-2">
            <div class="flex flex-wrap justify-between gap-x-6">
                <h3 class="min-w-0 leading-snug font-medium wrap-anywhere">
                    <RouterLink v-if="product" :to="{ name: 'product', params: { slug: product.slug } }" class="underline-offset-4 hover:underline">
                        {{ product.name }}
                    </RouterLink>
                    <template v-else>{{ item.name }}</template>
                </h3>
                <p v-if="product" class="text-muted tabular-nums">{{ formatPrice(currentPrice(product)) }} cada</p>
            </div>

            <p v-if="error" class="font-medium text-danger">{{ error }}</p>

            <div class="mt-auto flex flex-wrap items-center gap-x-5 gap-y-2">
                <QuantityInput
                    v-if="product?.in_stock"
                    :model-value="item.quantity"
                    :label="`Quantidade de ${product.name}`"
                    @update:model-value="$emit('quantity', $event)"
                />
                <button type="button" class="min-h-11 font-medium text-brand underline-offset-4 hover:underline" @click="$emit('remove')">
                    Remover<span class="sr-only"> {{ item.name }}</span>
                </button>
                <strong v-if="product?.in_stock" class="ml-auto text-xl tabular-nums">
                    {{ formatPrice(Number(currentPrice(product)) * item.quantity) }}
                </strong>
            </div>
        </div>
    </li>
</template>
