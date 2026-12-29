<script setup>
defineProps({
    order: { type: Object, required: true },
});

const colors = {
    pending: 'bg-sun text-ink',
    delivering: 'bg-brand text-white',
    delivered: 'bg-surface text-ink',
    cancelled: 'bg-surface text-muted line-through',
};
</script>

<template>
    <span class="inline-block rounded-md px-3 py-1 font-semibold" :class="colors[order.status]">{{ order.status_label }}</span>
</template>
