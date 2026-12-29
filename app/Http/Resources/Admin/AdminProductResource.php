<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\CategoryResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Inclui dados internos (estoque e situação) que a API pública não mostra.
 *
 * @mixin Product
 */
class AdminProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'brand' => $this->brand,
            'description' => $this->description,
            'volume_ml' => $this->volume_ml,
            'units_per_package' => $this->units_per_package,
            'price' => $this->price,
            'promotional_price' => $this->promotional_price,
            'stock' => $this->stock,
            'is_alcoholic' => $this->is_alcoholic,
            'is_active' => $this->is_active,
            'image_url' => $this->imageUrl(),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
