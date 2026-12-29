import { ref } from 'vue';

/** Executa uma busca e controla os estados de carregando e erro. */
export function useAsync(fetcher, initialValue) {
    const data = ref(initialValue);
    const loading = ref(true);
    const error = ref(null);
    let lastRequest = 0;

    async function load() {
        const request = ++lastRequest;
        loading.value = true;
        error.value = null;

        try {
            const result = await fetcher();

            // Ignora respostas antigas que chegam depois de uma busca mais nova.
            if (request === lastRequest) {
                data.value = result;
            }
        } catch (reason) {
            if (request === lastRequest) {
                console.error(reason);
                error.value = reason;
            }
        } finally {
            if (request === lastRequest) {
                loading.value = false;
            }
        }
    }

    load();

    return { data, loading, error, load };
}
