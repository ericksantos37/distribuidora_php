<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadProductImageRequest;
use App\Http\Resources\Admin\AdminProductResource;
use App\Models\Product;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Response;

#[Group('Admin - Produtos')]
class ProductImageController extends Controller
{
    /** Enviar ou trocar a imagem do produto */
    public function store(UploadProductImageRequest $request, Product $product): AdminProductResource
    {
        $path = $request->file('image')->store('products', Product::IMAGE_DISK);
        abort_if($path === false, 500, 'Não foi possível salvar a imagem.');

        $product->replaceImage($path);

        return new AdminProductResource($product->load('category'));
    }

    /** Remover a imagem do produto */
    public function destroy(Product $product): Response
    {
        $product->replaceImage(null);

        return response()->noContent();
    }
}
