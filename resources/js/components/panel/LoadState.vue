<script setup>
/** Mostra carregando ou erro; quando os dados chegam, mostra o conteúdo. */
defineProps({
    ready: { type: Boolean, required: true },
    error: { type: Object, default: null },
});
defineEmits(['retry']);
</script>

<template>
    <div v-if="error" role="alert" class="mt-6">
        <p>Não foi possível carregar os dados.</p>
        <button type="button" class="mt-3 min-h-11 rounded-md border border-ink px-4 font-semibold hover:bg-surface" @click="$emit('retry')">Tentar de novo</button>
    </div>
    <p v-else-if="!ready" class="mt-6 text-muted">Carregando…</p>
    <slot v-else />
</template>
