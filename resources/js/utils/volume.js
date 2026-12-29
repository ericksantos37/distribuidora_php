/** 350 vira "350 ml" e 2000 vira "2 L". */
export const formatVolume = (ml) => (ml >= 1000 ? `${(ml / 1000).toLocaleString('pt-BR')} L` : `${ml} ml`);
