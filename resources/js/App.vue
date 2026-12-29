<script setup>
import { useRoute } from 'vue-router';
import AppFooter from './components/AppFooter.vue';
import AppHeader from './components/AppHeader.vue';
import { useAuth } from './composables/useAuth';

const route = useRoute();
const { user, isLoggedIn, loadUser } = useAuth();

// Ao recarregar a página só o token está salvo; o menu precisa saber o tipo de conta.
if (isLoggedIn.value && !user.value) {
    loadUser().catch(console.error);
}
</script>

<template>
    <div class="flex min-h-dvh flex-col">
        <AppHeader />
        <main class="flex-1">
            <RouterView />
        </main>
        <AppFooter v-if="!route.meta.panel" />
    </div>
</template>
