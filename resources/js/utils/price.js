const formatter = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

export const formatPrice = (value) => formatter.format(Number(value));

/** Preço que o cliente paga: o promocional, se houver. */
export const currentPrice = (product) => product.promotional_price ?? product.price;

export const discountPercent = (product) =>
    Math.round((1 - Number(product.promotional_price) / Number(product.price)) * 100);
