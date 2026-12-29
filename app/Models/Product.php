<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\HasSlug;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'category_id', 'name', 'slug', 'brand', 'description', 'volume_ml',
    'units_per_package', 'price', 'promotional_price', 'stock', 'is_alcoholic', 'is_active',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasSlug;

    public const IMAGE_DISK = 'public';

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $product->search_text = self::normalizeForSearch("{$product->name} {$product->brand}");
        });

        static::deleted(function (Product $product) {
            if ($product->image_path) {
                Storage::disk(self::IMAGE_DISK)->delete($product->image_path);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'promotional_price' => 'decimal:2',
            'is_alcoholic' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Preço que o cliente paga: o promocional, se houver. */
    public function currentPrice(): string
    {
        return $this->promotional_price ?? $this->price;
    }

    /** Link público da imagem, ou null se o produto não tiver uma. */
    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : null;
    }

    /** Imagem para o catálogo: a do produto ou a padrão "Sem foto". */
    public function catalogImageUrl(): string
    {
        return $this->imageUrl() ?? asset('images/sem-foto.svg');
    }

    /** Salva o novo caminho e só depois apaga o arquivo antigo. */
    public function replaceImage(?string $path): void
    {
        $oldPath = $this->image_path;

        $this->image_path = $path;
        $this->save();

        if ($oldPath && $oldPath !== $path) {
            Storage::disk(self::IMAGE_DISK)->delete($oldPath);
        }
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeOnSale(Builder $query): void
    {
        $query->whereNotNull('promotional_price');
    }

    /** Ordena pela quantidade vendida, sem contar pedidos cancelados. */
    public function scopeBestSellers(Builder $query): void
    {
        $query->withSum([
            'orderItems as sold_quantity' => fn (Builder $items) => $items->whereRelation('order', 'status', '!=', OrderStatus::Cancelled),
        ], 'quantity')->orderByDesc('sold_quantity');
    }

    /** Encontra produtos cujo nome ou marca contenha todas as palavras, mesmo incompletas. */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $normalized = self::normalizeForSearch($term);

        // Termo só com símbolos (ex.: "%") não corresponde a nenhum produto.
        if ($normalized === '') {
            $query->whereRaw('1 = 0');

            return;
        }

        foreach (explode(' ', $normalized) as $word) {
            $query->where('search_text', 'like', "%{$word}%");
        }
    }

    public function scopeInCategory(Builder $query, ?string $slug): void
    {
        if (filled($slug)) {
            $query->whereRelation('category', 'slug', $slug);
        }
    }

    /** Coloca primeiro os produtos cujo nome começa com o termo. */
    public function scopeStartingWithFirst(Builder $query, string $term): void
    {
        $query->orderByRaw('case when search_text like ? then 0 else 1 end', [self::normalizeForSearch($term).'%']);
    }

    /** "Água com Gás" vira "agua com gas"; símbolos, inclusive % e _, são removidos. */
    private static function normalizeForSearch(string $text): string
    {
        return Str::slug($text, ' ');
    }
}
