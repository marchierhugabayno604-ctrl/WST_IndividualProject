<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReplaceProductRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserProductsController extends Controller
{
    public function index(Request $request, User $user): JsonResponse
    {
        abort_unless(
            $request->user()->tokenCan('product:read')
                && ($request->user()->tokenCan('user:read') || $request->user()->getKey() == $user->getKey()),
            403,
        );
        $products = ProductQuery::filtered($user->products()->getQuery(), $request)->paginate(15)->withQueryString();

        return ApiResponse::success(ProductResource::collection($products)->resolve($request), 'User products retrieved.', 200, [
            'current_page' => $products->currentPage(),
            'per_page' => $products->perPage(),
            'total' => $products->total(),
            'last_page' => $products->lastPage(),
        ]);
    }

    public function store(StoreProductRequest $request, User $user): JsonResponse
    {
        $this->authorize('createFor', [Product::class, $user]);
        $product = $user->products()->create($request->mappedAttributes());

        return ApiResponse::success((new ProductResource($product))->resolve($request), 'Product created for user.', 201);
    }

    public function replace(ReplaceProductRequest $request, User $user, Product $product): JsonResponse
    {
        $this->assertProductBelongsToUser($user, $product);
        $this->authorize('update', $product);
        $product->update($request->mappedAttributes());

        return ApiResponse::success((new ProductResource($product->refresh()))->resolve($request), 'User product replaced.');
    }

    public function update(UpdateProductRequest $request, User $user, Product $product): JsonResponse
    {
        $this->assertProductBelongsToUser($user, $product);
        $this->authorize('update', $product);
        $product->update($request->mappedAttributes());

        return ApiResponse::success((new ProductResource($product->refresh()))->resolve($request), 'User product updated.');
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
