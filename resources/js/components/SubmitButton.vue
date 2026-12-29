<script setup>
defineProps({
    submitting: { type: Boolean, default: false },
});
</script>

<template>
    <button
        type="submit"
        class="min-h-12 rounded-md bg-brand px-6 font-semibold text-white hover:bg-brand-dark disabled:opacity-60"
        :disabled="submitting"
    >
        <slot />
    </button>
</template>
