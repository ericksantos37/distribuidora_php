<script setup>
import AddToCartButton from './AddToCartButton.vue';
import ProductPrice from './ProductPrice.vue';

defineProps({
    product: { type: Object, required: true },
});
</script>

<template>
    <article class="flex flex-col overflow-hidden rounded-lg border border-line bg-white">
        <img
            :src="product.image_url"
            :alt="product.name"
            width="600"
            height="600"
            loading="lazy"
            class="aspect-square w-full bg-[#f1f3f5] object-contain sm:aspect-4/3"
        />
        <div class="flex flex-1 flex-col gap-2 p-3 sm:p-4">
            <h3 class="leading-snug font-medium break-words">{{ product.name }}</h3>
            <ProductPrice :product="product" class="mt-auto" />
            <AddToCartButton :product="product" />
            <RouterLink
                :to="{ name: 'product', params: { slug: product.slug } }"
                class="flex min-h-11 items-center justify-center font-semibold text-brand underline-offset-4 hover:underline"
            >
                Ver mais<span class="sr-only"> sobre {{ product.name }}</span>
            </RouterLink>
        </div>
    </article>
</template>
