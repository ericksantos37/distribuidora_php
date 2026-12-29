<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListAdminProductsRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\Admin\AdminProductResource;
use App\Models\Product;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Admin - Produtos')]
class ProductController extends Controller
{
    /** Listar e pesquisar produtos (inclui os inativos) */
    public function index(ListAdminProductsRequest $request): AnonymousResourceCollection
    {
        return AdminProductResource::collection(
            Product::with('category')
                ->search($request->validated('search'))
                ->inCategory($request->validated('category'))
                ->when($request->validated('status'), fn ($query, $status) => match ($status) {
                    'active' => $query->where('is_active', true),
                    'inactive' => $query->where('is_active', false),
                    'out_of_stock' => $query->where('stock', 0),
                })
                ->when($request->boolean('on_sale'), fn ($query) => $query->onSale())
                ->orderBy('name')
                ->orderBy('id')
                ->paginate((int) ($request->validated('per_page') ?? 20))
                ->withQueryString()
        );
    }

    /** Cadastrar produto */
    public function store(StoreProductRequest $request): AdminProductResource
    {
        // refresh() traz os valores padrão definidos no banco.
        $product = Product::create($request->validated())->refresh();

        return new AdminProductResource($product->load('category'));
    }

    /** Ver produto */
    public function show(Product $product): AdminProductResource
    {
        return new AdminProductResource($product->load('category'));
    }

    /** Editar produto */
    public function update(UpdateProductRequest $request, Product $product): AdminProductResource
    {
        $product->update($request->validated());

        return new AdminProductResource($product->load('category'));
    }

    /** Excluir produto */
    public function destroy(Product $product): Response
    {
        $product->delete();

        return response()->noContent();
    }
}
