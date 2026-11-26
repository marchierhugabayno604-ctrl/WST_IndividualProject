<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\ProductFilter;
use App\Http\Requests\Api\V1\ReplaceProductRequest;
use App\Http\Requests\Api\V1\StoreProductRequest;
use App\Http\Requests\Api\V1\UpdateProductRequest;
use App\Http\Resources\V1\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserProductsController extends APIController
{
    public function index(Request $request, User $user, ProductFilter $filters): JsonResponse
    {
        abort_unless(
            $request->user()->tokenCan('product:read')
                && ($request->user()->tokenCan('user:read') || $request->user()->getKey() == $user->getKey()),
            403,
        );
        $products = Product::where('user_id', $user->id)
            ->filter($filters)
            ->paginate(15)
            ->withQueryString();

        return ProductResource::collection($products)->response();
    }

    public function store(StoreProductRequest $request, User $user): JsonResponse
    {
        $this->authorize('createFor', [Product::class, $user]);
        $product = $user->products()->create($request->mappedAttributes());

        return (new ProductResource($product))->response()->setStatusCode(201);
    }

    public function replace(ReplaceProductRequest $request, User $user, Product $product): JsonResponse
    {
        if (! $this->isAble('replace', $product)) {
            return $this->notAuthorized('You are not authorized to replace this product.');
        }
        $product->update($request->mappedAttributes());

        return (new ProductResource($product->refresh()))->response();
    }

    public function update(UpdateProductRequest $request, User $user, Product $product): JsonResponse
    {
        if (! $this->isAble('update', $product)) {
            return $this->notAuthorized('You are not authorized to update this product.');
        }
        $product->update($request->mappedAttributes());

        return (new ProductResource($product->refresh()))->response();
    }

    public function destroy(Request $request, User $user, Product $product): JsonResponse
    {
        $this->authorize('delete', $product);
        $product->delete();

        return $this->ok('Product successfully deleted');
    }

    private function assertProductBelongsToUser(User $user, Product $product): void
    {
        abort_unless($product->user_id === $user->id, 404);
    }
}
