<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    slides: { type: Array, required: true },
});

const INTERVAL_MS = 6000;

const current = ref(0);
const playing = ref(!window.matchMedia('(prefers-reduced-motion: reduce)').matches);
const hovered = ref(false);
const focused = ref(false);
const running = computed(() => playing.value && !hovered.value && !focused.value);
let timer;

function goTo(index) {
    current.value = (index + props.slides.length) % props.slides.length;
}

onMounted(() => {
    timer = setInterval(() => {
        if (running.value && !document.hidden) {
            goTo(current.value + 1);
        }
    }, INTERVAL_MS);
});

onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <section
        aria-roledescription="carrossel"
        aria-label="Destaques"
        class="relative overflow-hidden bg-line"
        @mouseenter="hovered = true"
        @mouseleave="hovered = false"
        @focusin="focused = true"
        @focusout="focused = false"
    >
        <div
            class="flex transition-transform duration-500 ease-out motion-reduce:transition-none"
            :style="{ transform: `translateX(-${current * 100}%)` }"
        >
            <div
                v-for="(slide, index) in slides"
                :key="index"
                role="group"
                aria-roledescription="slide"
                :aria-label="`${index + 1} de ${slides.length}`"
                :aria-hidden="index !== current"
                class="w-full shrink-0"
            >
                <img
                    :src="slide.image"
                    :alt="slide.alt"
                    width="1600"
                    height="560"
                    class="h-64 w-full object-cover sm:h-80 lg:h-[26rem]"
                />
            </div>
        </div>

        <button
            type="button"
            aria-label="Imagem anterior"
            class="absolute top-1/2 left-3 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-white shadow-md hover:bg-sun sm:left-6"
            @click="goTo(current - 1)"
        >
            <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7" /></svg>
        </button>
        <button
            type="button"
            aria-label="Próxima imagem"
            class="absolute top-1/2 right-3 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-white shadow-md hover:bg-sun sm:right-6"
            @click="goTo(current + 1)"
        >
            <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7" /></svg>
        </button>

        <div class="absolute inset-x-0 bottom-3 flex items-center justify-center">
            <div class="flex items-center rounded-full bg-white px-2 shadow-md">
                <button
                    type="button"
                    class="grid size-9 place-items-center"
                    :aria-label="playing ? 'Pausar troca automática' : 'Retomar troca automática'"
                    @click="playing = !playing"
                >
                    <svg viewBox="0 0 24 24" class="size-4" fill="currentColor" aria-hidden="true">
                        <path :d="playing ? 'M6 5h4v14H6zM14 5h4v14h-4z' : 'M7 4l13 8-13 8z'" />
                    </svg>
                </button>
                <button
                    v-for="(slide, index) in slides"
                    :key="index"
                    type="button"
                    class="grid size-9 place-items-center"
                    :aria-label="`Ir para a imagem ${index + 1}`"
                    :aria-current="index === current"
                    @click="goTo(index)"
                >
                    <span class="size-3 rounded-full" :class="index === current ? 'bg-brand' : 'bg-faint'" />
                </button>
            </div>
        </div>
    </section>
</template>
