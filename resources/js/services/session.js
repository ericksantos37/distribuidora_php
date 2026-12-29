import { ref } from 'vue';

const STORAGE_KEY = 'token';

function readToken() {
    try {
        return localStorage.getItem(STORAGE_KEY);
    } catch {
        return null;
    }
}

/** Token de acesso à API. Nulo quando ninguém está conectado. */
export const token = ref(readToken());

export function setToken(value) {
    token.value = value;

    try {
        if (value) {
            localStorage.setItem(STORAGE_KEY, value);
        } else {
            localStorage.removeItem(STORAGE_KEY);
        }
    } catch {
        // Navegação privada: a sessão vale só até fechar a página.
    }
}
