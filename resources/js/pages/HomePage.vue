<script setup>
import HomeCarousel from '../components/HomeCarousel.vue';
import LoadError from '../components/LoadError.vue';
import ProductCard from '../components/ProductCard.vue';
import PromotionItem from '../components/PromotionItem.vue';
import { useAsync } from '../composables/useAsync';
import { banners } from '../config/banners';
import { fetchBestSellers, fetchPromotions } from '../services/api';

const { data: bestSellers, loading: loadingBest, error: bestFailed, load: loadBest } = useAsync(fetchBestSellers, []);
const { data: promotions, loading: loadingPromotions, error: promotionsFailed, load: loadPromotions } = useAsync(fetchPromotions, []);
</script>

<template>
    <h1 class="sr-only">Distribuidora de bebidas</h1>

    <HomeCarousel :slides="banners" />

    <section class="container-page py-12" aria-labelledby="best-sellers" :aria-busy="loadingBest">
        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-1">
            <h2 id="best-sellers" class="text-4xl">Mais vendidos</h2>
            <RouterLink :to="{ name: 'catalog' }" class="flex min-h-11 items-center font-semibold text-brand underline-offset-4 hover:underline">
                Ver catálogo completo
            </RouterLink>
        </div>

        <LoadError v-if="bestFailed" @retry="loadBest" />
        <p v-else-if="!loadingBest && !bestSellers.length" class="mt-6 text-muted">Nenhum produto cadastrado ainda.</p>
        <div v-else class="mt-5 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
            <template v-if="loadingBest">
                <div v-for="n in 8" :key="n" class="h-96 animate-pulse rounded-lg bg-surface motion-reduce:animate-none" />
            </template>
            <ProductCard v-for="product in bestSellers" v-else :key="product.id" :product="product" />
        </div>
    </section>

    <!-- Sem nenhuma promoção, a seção não aparece. -->
    <section
        v-if="loadingPromotions || promotionsFailed || promotions.length"
        class="bg-sun py-12"
        aria-labelledby="promotions"
        :aria-busy="loadingPromotions"
    >
        <div class="container-page">
            <h2 id="promotions" class="text-4xl">Promoções</h2>

            <LoadError v-if="promotionsFailed" @retry="loadPromotions" />
            <ul v-else class="mt-5 grid gap-4 lg:grid-cols-2">
                <template v-if="loadingPromotions">
                    <li v-for="n in 4" :key="n" class="h-38 animate-pulse rounded-lg bg-white/60 motion-reduce:animate-none" />
                </template>
                <PromotionItem v-for="product in promotions" v-else :key="product.id" :product="product" />
            </ul>
        </div>
    </section>
</template>
