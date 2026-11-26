<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\ProductFilter;
use App\Http\Requests\ReplaceProductRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource as LegacyProductResource;
use App\Http\Resources\V1\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductQuery;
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
        $products = ProductQuery::sorted(
            Product::where('user_id', $user->id)->filter($filters),
            $request,
        )->paginate(15)->withQueryString();

        return ProductResource::collection($products)->response();
    }

    public function store(StoreProductRequest $request, User $user): JsonResponse
    {
        $this->authorize('createFor', [Product::class, $user]);
        $product = $user->products()->create($request->mappedAttributes());

        return ApiResponse::success((new LegacyProductResource($product))->resolve($request), 'Product created for user.', 201);
    }

    public function replace(ReplaceProductRequest $request, User $user, Product $product): JsonResponse
    {
        $this->assertProductBelongsToUser($user, $product);
        $this->authorize('update', $product);
        $product->update($request->mappedAttributes());

        return ApiResponse::success((new LegacyProductResource($product->refresh()))->resolve($request), 'User product replaced.');
    }

    public function update(UpdateProductRequest $request, User $user, Product $product): JsonResponse
    {
        $this->assertProductBelongsToUser($user, $product);
        $this->authorize('update', $product);
        $product->update($request->mappedAttributes());

        return ApiResponse::success((new LegacyProductResource($product->refresh()))->resolve($request), 'User product updated.');
    }

    public function destroy(Request $request, User $user, Product $product): JsonResponse
    {
        $this->assertProductBelongsToUser($user, $product);
        $this->authorize('delete', $product);
        $product->delete();

        return ApiResponse::success(null, 'User product deleted.');
    }

    private function assertProductBelongsToUser(User $user, Product $product): void
    {
        abort_unless($product->user_id === $user->id, 404);
    }
}
