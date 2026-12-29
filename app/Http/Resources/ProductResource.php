<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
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
            'in_stock' => $this->stock > 0,
            'is_alcoholic' => $this->is_alcoholic,
            'image_url' => $this->catalogImageUrl(),
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
