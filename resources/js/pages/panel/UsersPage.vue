<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import PaginationNav from '../../components/PaginationNav.vue';
import LoadState from '../../components/panel/LoadState.vue';
import { useAsync } from '../../composables/useAsync';
import { useAuth } from '../../composables/useAuth';
import { roles } from '../../config/roles';
import { fetchUsers, updateUserRole } from '../../services/adminApi';
import { formatPhone } from '../../utils/address';
import { actionMessage } from '../../utils/errors';

const route = useRoute();
const router = useRouter();
const { user: me } = useAuth();
const page = computed(() => Math.max(Number.parseInt(route.query.pagina, 10) || 1, 1));
const { data: result, error, load } = useAsync(() => fetchUsers(page.value), null);
const chosen = reactive({}); // papel escolhido e ainda não salvo, por usuário
const savingId = ref(null);
const notice = ref({ id: null, text: '', failed: false });

watch(page, () => {
    if (route.name === 'panel-users') {
        load();
    }
});

const changed = (user) => chosen[user.id] !== undefined && chosen[user.id] !== user.role;

async function save(user) {
    savingId.value = user.id;

    try {
        await updateUserRole(user.id, chosen[user.id]);
        await load();
        delete chosen[user.id];
        notice.value = { id: user.id, text: 'Tipo de conta alterado.', failed: false };
    } catch (reason) {
        console.error(reason);
        notice.value = { id: user.id, text: actionMessage(reason, 'Você não pode mudar o próprio tipo de conta.'), failed: true };
    } finally {
        savingId.value = null;
    }
}
</script>

<template>
    <h1 class="text-4xl">Usuários</h1>
    <p class="mt-3 max-w-prose text-muted">Funcionários cadastram e editam produtos, categorias e pedidos. Administradores também excluem e gerenciam usuários.</p>

    <LoadState :ready="result !== null" :error="error" @retry="load">
        <ul class="mt-6 border-t border-line">
            <li v-for="user in result.data" :key="user.id" class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-b border-line py-4">
                <div class="min-w-0">
                    <p class="font-medium wrap-anywhere">{{ user.name }}</p>
                    <p class="wrap-anywhere text-muted">{{ user.email }}{{ user.phone ? `, ${formatPhone(user.phone)}` : '' }}</p>
                    <p v-if="notice.id === user.id" :role="notice.failed ? 'alert' : 'status'" class="font-medium" :class="notice.failed ? 'text-danger' : 'text-brand'">{{ notice.text }}</p>
                </div>
                <p v-if="user.id === me?.id" class="font-medium">Administrador (você)</p>
                <div v-else class="flex items-center gap-3">
                    <select
                        :value="chosen[user.id] ?? user.role"
                        :aria-label="`Tipo de conta de ${user.name}`"
                        class="h-11 rounded-md border border-field bg-white px-3"
                        @change="chosen[user.id] = $event.target.value"
                    >
                        <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
                    </select>
                    <button
                        type="button"
                        class="min-h-11 rounded-md bg-brand px-4 font-semibold text-white hover:bg-brand-dark disabled:bg-surface disabled:text-muted"
                        :disabled="!changed(user) || savingId === user.id"
                        @click="save(user)"
                    >
                        Salvar
                    </button>
                </div>
            </li>
        </ul>
        <PaginationNav :page="page" :last-page="result.meta.last_page" @change="router.push({ query: { pagina: $event > 1 ? $event : undefined } })" />
    </LoadState>
</template>
