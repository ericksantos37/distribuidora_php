<script setup>
defineEmits(['retry']);
</script>

<template>
    <div role="alert" class="mt-6">
        <p>Não foi possível carregar os produtos.</p>
        <button
            type="button"
            class="mt-3 min-h-11 rounded-md border border-ink px-4 font-semibold hover:bg-ink hover:text-white"
            @click="$emit('retry')"
        >
            Tentar de novo
        </button>
    </div>
</template>
