<script setup>
import { computed } from 'vue';

const props = defineProps({
    categories: { type: Array, required: true },
    selected: { type: String, default: '' },
    search: { type: String, default: '' },
});

const options = computed(() => [
    {
        slug: '',
        name: 'Todos os produtos',
        products_count: props.categories.reduce((total, category) => total + category.products_count, 0),
    },
    ...props.categories,
]);

// Trocar de categoria mantém a pesquisa e volta para a primeira página.
const linkTo = (slug) => ({
    name: 'catalog',
    query: { busca: props.search || undefined, categoria: slug || undefined },
});
</script>

<template>
    <nav aria-label="Categorias">
        <h2 class="hidden text-2xl lg:block">Categorias</h2>
        <ul class="-mx-4 flex gap-2 overflow-x-auto px-4 py-1 sm:-mx-6 sm:px-6 lg:mx-0 lg:mt-3 lg:flex-col lg:gap-1 lg:overflow-visible lg:p-0">
            <li v-for="option in options" :key="option.slug" class="shrink-0">
                <RouterLink
                    :to="linkTo(option.slug)"
                    :aria-current="option.slug === selected ? 'true' : undefined"
                    active-class=""
                    exact-active-class=""
                    class="flex min-h-11 items-center justify-between gap-3 rounded-md border px-3 font-medium lg:border-transparent"
                    :class="option.slug === selected ? 'border-brand bg-brand text-white' : 'border-line hover:bg-surface'"
                >
                    {{ option.name }}
                    <span class="text-sm tabular-nums" :class="{ 'text-muted': option.slug !== selected }">{{ option.products_count }}</span>
                </RouterLink>
            </li>
        </ul>
    </nav>
</template>
