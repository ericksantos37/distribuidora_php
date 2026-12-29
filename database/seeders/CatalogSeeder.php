<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Catálogo fictício para desenvolvimento. Pode ser executado mais de uma vez. */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        // [nome, marca, volume em ml, unidades por embalagem, preço, estoque, alcoólico, preço promocional (opcional)]
        $catalog = [
            'Cervejas' => [
                ['Cerveja Pilsen Lata 350ml - Caixa com 12', 'Serra Clara', 350, 12, 42.90, 80, true, 36.90],
                ['Cerveja IPA Garrafa 600ml', 'Serra Clara', 600, 1, 18.90, 35, true],
            ],
            'Refrigerantes' => [
                ['Refrigerante Cola 2L - Fardo com 6', 'Borbulha', 2000, 6, 47.90, 60, false, 41.90],
                ['Refrigerante Guaraná Lata 350ml - Caixa com 12', 'Borbulha', 350, 12, 36.90, 0, false],
            ],
            'Águas' => [
                ['Água Mineral sem Gás 500ml - Fardo com 12', 'Fonte Azul', 500, 12, 15.90, 120, false],
                ['Água Mineral com Gás 500ml - Fardo com 12', 'Fonte Azul', 500, 12, 18.90, 90, false],
            ],
            'Destilados' => [
                ['Cachaça Prata 700ml', 'Engenho Velho', 700, 1, 34.90, 25, true],
                ['Gin London Dry 750ml', 'Torre Norte', 750, 1, 79.90, 15, true, 67.90],
            ],
            'Vinhos' => [
                ['Vinho Tinto Seco 750ml', 'Vale do Sol', 750, 1, 39.90, 40, true],
            ],
            'Energéticos' => [
                ['Energético Tradicional 473ml - Pack com 6', 'Raio', 473, 6, 49.90, 50, false, 42.90],
            ],
        ];

        foreach ($catalog as $categoryName => $products) {
            $category = Category::updateOrCreate(['slug' => Str::slug($categoryName)], ['name' => $categoryName]);

            foreach ($products as $product) {
                [$name, $brand, $volume, $units, $price, $stock, $alcoholic] = $product;

                Product::updateOrCreate(['slug' => Str::slug($name)], [
                    'category_id' => $category->id,
                    'name' => $name,
                    'brand' => $brand,
                    'volume_ml' => $volume,
                    'units_per_package' => $units,
                    'price' => $price,
                    'promotional_price' => $product[7] ?? null,
                    'stock' => $stock,
                    'is_alcoholic' => $alcoholic,
                ]);
            }
        }
    }
}
