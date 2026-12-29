import { fetchReceiptUrl } from '../services/api';

/** Abre o comprovante em outra aba. Se falhar, fecha a aba e repassa o erro. */
export async function openOrderReceipt(orderId) {
    // A aba precisa abrir no clique; depois da espera, o navegador bloquearia.
    const tab = window.open('', '_blank');

    try {
        const url = await fetchReceiptUrl(orderId);

        if (tab) {
            tab.opener = null;
            tab.location.href = url;
        } else {
            window.location.href = url;
        }
    } catch (error) {
        tab?.close();
        throw error;
    }
}
