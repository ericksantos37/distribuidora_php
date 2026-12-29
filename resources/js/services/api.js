import { setToken, token } from './session';

/** Erro com o código da resposta e as mensagens de cada campo (validação). */
export class ApiError extends Error {
    constructor(status, path, errors = {}) {
        super(`A API respondeu ${status} em ${path}`);
        this.status = status;
        this.errors = Object.fromEntries(Object.entries(errors).map(([field, messages]) => [field, messages[0]]));
    }
}

export async function request(method, path, body) {
    const isFile = body instanceof FormData; // o navegador define o Content-Type do envio de arquivos
    const usedToken = token.value;
    const response = await fetch(`/api${path}`, {
        method,
        headers: {
            Accept: 'application/json',
            ...(body && !isFile && { 'Content-Type': 'application/json' }),
            ...(usedToken && { Authorization: `Bearer ${usedToken}` }),
        },
        body: isFile ? body : body && JSON.stringify(body),
    });

    if (!response.ok) {
        // Token vencido ou cancelado: encerra a sessão neste navegador.
        if (response.status === 401 && usedToken && usedToken === token.value) {
            setToken(null);
        }

        const details = await response.json().catch(() => ({}));
        throw new ApiError(response.status, path, details.errors);
    }

    return response.status === 204 ? null : response.json();
}

/** Parâmetros vazios não são enviados. */
export function get(path, params = {}) {
    const filled = Object.entries(params).filter(([, value]) => value !== undefined && value !== null && value !== '');
    const query = new URLSearchParams(filled).toString();

    return request('GET', `${path}${query ? `?${query}` : ''}`);
}

export const fetchBestSellers = async () => (await get('/products/best-sellers')).data;

export const fetchPromotions = async () => (await get('/products', { on_sale: 1, per_page: 8 })).data;

export const fetchCategories = async () => (await get('/categories')).data;

/** Devolve { data, meta }: os produtos da página e os dados da paginação. */
export const fetchProducts = ({ search, category, page }) => get('/products', { search, category, page, per_page: 12 });

/** Produtos do carrinho, com preço e estoque atuais. */
export const fetchProductsByIds = async (ids) =>
    (await request('GET', `/products?per_page=50&${ids.map((id) => `ids[]=${encodeURIComponent(id)}`).join('&')}`)).data;

export const fetchSuggestions = async ({ search, category }) => (await get('/products/suggestions', { search, category })).data;

export const fetchProduct = async (slug) => (await get(`/products/${encodeURIComponent(slug)}`)).data;

/** Cadastro e login devolvem { user, token }. */
export const register = (data) => request('POST', '/register', data);

export const login = (credentials) => request('POST', '/login', credentials);

export const logout = () => request('POST', '/logout');

export const fetchMe = async () => (await get('/me')).data;

export const updateMe = async (data) => (await request('PATCH', '/me', data)).data;

export const createOrder = async (data) => (await request('POST', '/orders', data)).data;

/** Devolve { data, meta }: os pedidos da página e os dados da paginação. */
export const fetchOrders = (page) => get('/orders', { page });

export const fetchOrder = async (id) => (await get(`/orders/${encodeURIComponent(id)}`)).data;

export const cancelOrder = async (id) => (await request('POST', `/orders/${encodeURIComponent(id)}/cancel`)).data;

export const fetchReceiptUrl = async (id) => (await get(`/orders/${encodeURIComponent(id)}/receipt`)).print_url;
