<script setup>
import { discountPercent } from '../utils/price';
import AddToCartButton from './AddToCartButton.vue';
import ProductPrice from './ProductPrice.vue';

defineProps({
    product: { type: Object, required: true },
});
</script>

<template>
    <li class="flex gap-4 rounded-lg bg-white p-3">
        <img
            :src="product.image_url"
            :alt="product.name"
            width="600"
            height="600"
            loading="lazy"
            class="size-24 shrink-0 rounded-md bg-[#f1f3f5] object-contain sm:size-32"
        />
        <div class="flex min-w-0 flex-1 flex-col gap-2">
            <h3 class="leading-snug font-medium break-words">
                <RouterLink :to="{ name: 'product', params: { slug: product.slug } }" class="underline-offset-4 hover:underline">
                    {{ product.name }}
                </RouterLink>
            </h3>
            <div class="mt-auto flex flex-wrap items-end justify-between gap-x-4 gap-y-2">
                <div>
                    <p class="font-semibold text-brand">{{ discountPercent(product) }}% de desconto</p>
                    <ProductPrice :product="product" />
                </div>
                <AddToCartButton :product="product" />
            </div>
        </div>
    </li>
</template>
