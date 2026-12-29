import { computed, ref, watch } from 'vue';
import * as api from '../services/api';
import { setToken, token } from '../services/session';

// Fora da função: todas as telas compartilham o mesmo usuário.
const user = ref(null);
const isLoggedIn = computed(() => token.value !== null);
const isAdmin = computed(() => user.value?.role === 'admin');
const isStaff = computed(() => isAdmin.value || user.value?.role === 'employee');

watch(token, (value) => {
    if (!value) {
        user.value = null;
    }
});

function startSession(session) {
    user.value = session.user;
    setToken(session.token);
}

export function useAuth() {
    return {
        user,
        isLoggedIn,
        isStaff,
        isAdmin,
        signIn: async (credentials) => startSession(await api.login(credentials)),
        signUp: async (data) => startSession(await api.register(data)),

        async signOut() {
            try {
                await api.logout();
            } catch (error) {
                console.error(error); // sem conexão, sai mesmo assim neste navegador
            }

            setToken(null);
        },

        async loadUser() {
            user.value = await api.fetchMe();
        },

        async updateUser(data) {
            user.value = await api.updateMe(data);
        },
    };
}
