<script setup>
import { computed, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import PaginationNav from '../components/PaginationNav.vue';
import CategoryMenu from '../components/CategoryMenu.vue';
import LoadError from '../components/LoadError.vue';
import ProductCard from '../components/ProductCard.vue';
import ProductSearch from '../components/ProductSearch.vue';
import { useAsync } from '../composables/useAsync';
import { fetchCategories, fetchProducts } from '../services/api';

const route = useRoute();
const router = useRouter();

// Os filtros ficam no endereço: /catalogo?busca=lata&categoria=cervejas&pagina=2
const text = (value) => (typeof value === 'string' ? value : '');
const search = computed(() => text(route.query.busca).slice(0, 100));
const category = computed(() => text(route.query.categoria));
const page = computed(() => Math.max(Number.parseInt(route.query.pagina, 10) || 1, 1));

const { data: categories } = useAsync(fetchCategories, []);
const { data: result, loading, error, load } = useAsync(
    () => fetchProducts({ search: search.value, category: category.value, page: page.value }),
    null,
);

const products = computed(() => result.value?.data ?? []);
const total = computed(() => result.value?.meta.total ?? 0);
const lastPage = computed(() => result.value?.meta.last_page ?? 1);
const categoryName = computed(() => categories.value.find(({ slug }) => slug === category.value)?.name);

watch([search, category, page], () => {
    // Ao sair para outra tela a query some; não é uma nova busca.
    if (route.name === 'catalog') {
        load();
    }
});

function applyFilters({ term = search.value, slug = category.value, pageNumber = 1 }) {
    router.push({
        name: 'catalog',
        query: {
            busca: term || undefined,
            categoria: slug || undefined,
            pagina: pageNumber > 1 ? pageNumber : undefined,
        },
    });
}
</script>

<template>
    <div class="container-page py-8 lg:py-10">
        <h1 class="text-5xl">Catálogo</h1>
        <ProductSearch class="mt-5" :term="search" :category="category" @search="applyFilters({ term: $event })" />

        <div class="mt-5 grid gap-x-10 gap-y-5 lg:mt-8 lg:grid-cols-[15rem_minmax(0,1fr)]">
            <CategoryMenu class="min-w-0 lg:sticky lg:top-24 lg:self-start" :categories="categories" :selected="category" :search="search" />

            <section aria-labelledby="results" :aria-busy="loading" class="min-w-0">
                <div class="flex min-h-11 flex-wrap items-baseline justify-between gap-x-6">
                    <h2 id="results" class="text-3xl">{{ category ? (categoryName ?? 'Categoria') : 'Todos os produtos' }}</h2>
                    <p v-if="result && !error" role="status" class="text-muted">
                        {{ total }} {{ total === 1 ? 'produto' : 'produtos' }}
                        <template v-if="search">para “{{ search }}”</template>
                    </p>
                </div>

                <LoadError v-if="error" @retry="load" />
                <div v-else-if="!result" class="mt-4 grid grid-cols-2 gap-3 sm:gap-5 md:grid-cols-3">
                    <div v-for="n in 6" :key="n" class="h-96 animate-pulse rounded-lg bg-surface motion-reduce:animate-none" />
                </div>
                <div v-else-if="!products.length" class="mt-6">
                    <p class="text-lg">Nenhum produto encontrado.</p>
                    <p class="mt-1 text-muted">Confira se o nome está certo ou procure em todas as categorias.</p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <button
                            v-if="search && category"
                            type="button"
                            class="min-h-11 rounded-md bg-brand px-4 font-semibold text-white hover:bg-brand-dark"
                            @click="applyFilters({ slug: '' })"
                        >
                            Procurar em todas as categorias
                        </button>
                        <button
                            type="button"
                            class="min-h-11 rounded-md border border-ink px-4 font-semibold hover:bg-ink hover:text-white"
                            @click="applyFilters({ term: '', slug: '' })"
                        >
                            Ver todos os produtos
                        </button>
                    </div>
                </div>
                <!-- Durante uma nova busca, mantém os produtos anteriores mais claros em vez de piscar a tela. -->
                <div v-else :class="{ 'opacity-50': loading }">
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:gap-5 md:grid-cols-3">
                        <ProductCard v-for="product in products" :key="product.id" :product="product" />
                    </div>
                    <PaginationNav :page="page" :last-page="lastPage" @change="applyFilters({ pageNumber: $event })" />
                </div>
            </section>
        </div>
    </div>
</template>
