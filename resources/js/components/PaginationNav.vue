<script setup>
defineProps({
    page: { type: Number, required: true },
    lastPage: { type: Number, required: true },
});
defineEmits(['change']);

const buttonClass =
    'min-h-11 rounded-md border border-ink px-4 font-semibold hover:bg-ink hover:text-white disabled:border-line disabled:bg-white disabled:text-muted';
</script>

<template>
    <nav v-if="lastPage > 1" aria-label="Páginas" class="mt-8 flex items-center justify-center gap-4">
        <button type="button" :class="buttonClass" :disabled="page <= 1" @click="$emit('change', page - 1)">Anterior</button>
        <span class="tabular-nums">Página {{ page }} de {{ lastPage }}</span>
        <button type="button" :class="buttonClass" :disabled="page >= lastPage" @click="$emit('change', page + 1)">Próxima</button>
    </nav>
</template>
