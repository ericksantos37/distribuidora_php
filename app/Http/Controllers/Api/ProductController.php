<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListProductsRequest;
use App\Http\Requests\SuggestProductsRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ProductSuggestionResource;
use App\Models\Product;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Catálogo público')]
class ProductController extends Controller
{
    /** Listar e pesquisar produtos (por nome, por categoria ou os dois juntos) */
    public function index(ListProductsRequest $request): AnonymousResourceCollection
    {
        return ProductResource::collection(
            Product::active()
                ->with('category')
                ->search($request->validated('search'))
                ->inCategory($request->validated('category'))
                ->orderBy('name')
                ->orderBy('id')
                ->paginate((int) ($request->validated('per_page') ?? 12))
                ->withQueryString()
        );
    }

    /** Sugestões enquanto a pessoa digita (até 8 produtos) */
    public function suggestions(SuggestProductsRequest $request): AnonymousResourceCollection
    {
        return ProductSuggestionResource::collection(
            Product::active()
                ->with('category')
                ->search($request->validated('search'))
                ->inCategory($request->validated('category'))
                ->startingWithFirst($request->validated('search'))
                ->orderBy('name')
                ->orderBy('id')
                ->limit(8)
                ->get()
        );
    }

    /** Ver produto */
    public function show(string $slug): ProductResource
    {
        return new ProductResource(
            Product::active()->with('category')->where('slug', $slug)->firstOrFail()
        );
    }
}
