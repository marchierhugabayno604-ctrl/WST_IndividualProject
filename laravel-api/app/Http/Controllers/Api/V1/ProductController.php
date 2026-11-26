<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\ReplaceProductRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource as LegacyProductResource;
use App\Http\Resources\V1\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\ProductQuery;

class ProductController extends APIController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Product::class);
        $query = ProductQuery::filtered(Product::query(), $request);

        // ?include=author: eager load the authors in one extra query
        if ($this->include('author') || $this->include('user')) {
            $query->with('author');
        }

        $products = $query->paginate(15)->withQueryString();

        return ProductResource::collection($products)->response();
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $this->authorize('create', Product::class);
        $product = $request->user()->products()->create($request->mappedAttributes());

        return ApiResponse::success((new LegacyProductResource($product))->resolve($request), 'Product created.', 201);
    }

    public function show(Request $request, Product $product): JsonResponse
    {
        $this->authorize('view', $product);
        $product = ProductQuery::loadRequestedRelationships($product, $request);

        // ?include=author: load the author of this product
        if ($this->include('author') || $this->include('user')) {
            return (new ProductResource($product->load('author')))->response();
        }

        return (new ProductResource($product))->response();
    }

    public function replace(ReplaceProductRequest $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);
        $product->update($request->mappedAttributes());

        return ApiResponse::success((new LegacyProductResource($product->refresh()))->resolve($request), 'Product replaced.');
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);
        $product->update($request->mappedAttributes());

        return ApiResponse::success((new LegacyProductResource($product->refresh()))->resolve($request), 'Product updated.');
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        $this->authorize('delete', $product);
        $product->delete();

        return ApiResponse::success(null, 'Product deleted.');
    }

}
