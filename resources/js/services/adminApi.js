import { get, request } from './api';

/** Devolve { data, meta }: os produtos da página e os dados da paginação. */
export const fetchProducts = ({ search, category, status, onSale, page }) =>
    get('/admin/products', { search, category, status, on_sale: onSale ? 1 : undefined, page });

export const fetchProduct = async (id) => (await get(`/admin/products/${id}`)).data;

export const createProduct = async (data) => (await request('POST', '/admin/products', data)).data;

export const updateProduct = async (id, data) => (await request('PATCH', `/admin/products/${id}`, data)).data;

export const deleteProduct = (id) => request('DELETE', `/admin/products/${id}`);

export function uploadProductImage(id, file) {
    const body = new FormData();
    body.append('image', file);

    return request('POST', `/admin/products/${id}/image`, body);
}

export const deleteProductImage = (id) => request('DELETE', `/admin/products/${id}/image`);

export const fetchCategories = async () => (await get('/admin/categories')).data;

export const createCategory = (name) => request('POST', '/admin/categories', { name });

export const updateCategory = (id, name) => request('PATCH', `/admin/categories/${id}`, { name });

export const deleteCategory = (id) => request('DELETE', `/admin/categories/${id}`);

export const fetchOrders = ({ status, page }) => get('/admin/orders', { status, page });

export const updateOrderStatus = (id, status) => request('PATCH', `/admin/orders/${id}/status`, { status });

export const fetchUsers = (page) => get('/admin/users', { page });

export const updateUserRole = (id, role) => request('PATCH', `/admin/users/${id}/role`, { role });
