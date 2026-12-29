export const STATES = [
    'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
    'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
];

export const formatPhone = (phone) => phone?.replace(/^(\d{2})(\d{4,5})(\d{4})$/, '($1) $2-$3') ?? '';

export const formatZipCode = (zipCode) => zipCode?.replace(/^(\d{5})(\d{3})$/, '$1-$2') ?? '';
