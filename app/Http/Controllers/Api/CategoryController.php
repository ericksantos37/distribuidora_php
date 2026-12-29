<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Catálogo público')]
class CategoryController extends Controller
{
    /** Listar categorias */
    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection(
            Category::withCount(['products' => fn ($query) => $query->active()])
                ->orderBy('name')
                ->get()
        );
    }
}
