<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReplaceProductRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\ProductQuery;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Product::class);
        $query = ProductQuery::filtered(Product::query(), $request);
        $products = $query->paginate(15)->withQueryString();

        return ApiResponse::success(ProductResource::collection($products)->resolve($request), 'Products retrieved.', 200, [
            'current_page' => $products->currentPage(),
            'per_page' => $products->perPage(),
            'total' => $products->total(),
            'last_page' => $products->lastPage(),
        ]);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $this->authorize('create', Product::class);
        $product = $request->user()->products()->create($request->mappedAttributes());

        return ApiResponse::success((new ProductResource($product))->resolve($request), 'Product created.', 201);
    }

    public function show(Request $request, Product $product): JsonResponse
    {
        $this->authorize('view', $product);
        $product = ProductQuery::loadRequestedRelationships($product, $request);

        return ApiResponse::success((new ProductResource($product))->resolve($request), 'Product retrieved.');
    }

    public function replace(ReplaceProductRequest $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);
        $product->update($request->mappedAttributes());

        return ApiResponse::success((new ProductResource($product->refresh()))->resolve($request), 'Product replaced.');
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);
        $product->update($request->mappedAttributes());

        return ApiResponse::success((new ProductResource($product->refresh()))->resolve($request), 'Product updated.');
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        $this->authorize('delete', $product);
        $product->delete();

        return ApiResponse::success(null, 'Product deleted.');
    }

}
