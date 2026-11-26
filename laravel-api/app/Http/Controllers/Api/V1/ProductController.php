<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\ReplaceProductRequest;
use App\Http\Requests\Api\V1\StoreProductRequest;
use App\Http\Requests\Api\V1\UpdateProductRequest;
use App\Http\Filters\V1\ProductFilter;
use App\Http\Resources\ProductResource as LegacyProductResource;
use App\Http\Resources\V1\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\ProductQuery;

class ProductController extends APIController
{
    public function index(ProductFilter $filters): JsonResponse
    {
        $this->authorize('viewAny', Product::class);
        // Apply the URL filters (?status=A, ?product=*, ?include=author ...)
        $products = Product::filter($filters)
            ->paginate(15)
            ->withQueryString();

        return ProductResource::collection($products)->response();
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $this->authorize('create', Product::class);
        $product = Product::create($request->mappedAttributes());

        return (new ProductResource($product))->response()->setStatusCode(201);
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
        if (! $this->isAble('replace', $product)) {
            return $this->notAuthorized('You are not authorized to replace this product.');
        }
        $product->update($request->mappedAttributes());

        return (new ProductResource($product->refresh()))->response();
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        if (! $this->isAble('update', $product)) {
            return $this->notAuthorized('You are not authorized to update this product.');
        }
        $product->update($request->mappedAttributes());

        return (new ProductResource($product->refresh()))->response();
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        $this->authorize('delete', $product);
        $product->delete();

        return $this->ok('Product successfully deleted');
    }

}
