<?php

namespace Tests\Feature\Api\V1;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    public function test_versioned_endpoints_require_a_jwt(): void
    {
        $this->getJson('/api/v1/products')->assertUnauthorized();
        $this->getJson('/api/v1/users')->assertUnauthorized();
    }

    public function test_registration_hashes_password_and_issues_least_privileged_jwt(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New Operator',
            'email' => 'operator@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.role', 'operator')
            ->assertJsonPath('data.token_type', 'bearer')
            ->assertJsonPath('data.expires_in', 3600)
            ->assertJsonMissingPath('data.user.password');

        $user = User::where('email', 'operator@example.test')->firstOrFail();
        $this->assertSame('operator', $user->role);
        $this->assertTrue(password_verify('password123', $user->password));

        $this->withToken($response->json('data.access_token'))
            ->getJson('/api/v1/users')
            ->assertForbidden();
    }

    public function test_jwt_login_me_refresh_and_logout_revoke_old_tokens(): void
    {
        $user = User::factory()->create([
            'email' => 'jwt@example.test',
            'password' => 'password123',
            'role' => 'operator',
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertOk()->assertJsonPath('message', 'Login successful');

        $token = $login->json('data.access_token');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $refresh = $this->withToken($token)->postJson('/api/v1/auth/refresh')
            ->assertOk()
            ->assertJsonPath('message', 'Token refreshed');

        $refreshedToken = $refresh->json('data.access_token');
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->withToken($refreshedToken)->postJson('/api/v1/auth/logout')->assertOk();
        $this->withToken($refreshedToken)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_invalid_login_returns_401_and_missing_fields_return_422(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'incorrect',
        ])->assertUnauthorized()->assertJsonPath('error.message', 'Invalid credentials.');

        $this->postJson('/api/v1/auth/login', ['password' => 'password123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_product_crud_filters_sorting_and_optional_fields(): void
    {
        $owner = User::factory()->create(['role' => 'operator']);
        $token = $this->tokenFor($owner);

        $created = $this->withToken($token)->postJson('/api/v1/products', [
            'data' => [
                'type' => 'products',
                'attributes' => [
                    'product' => 'Phone Case',
                    'description' => 'Protective case',
                    'price' => 29.95,
                    'status' => 'active',
                ],
                'relationships' => ['user' => ['data' => ['id' => $owner->id]]],
            ],
        ]);
        $created->assertCreated()
            ->assertJsonPath('data.attributes.product', 'Phone Case')
            ->assertJsonPath('data.relationships.author.data.id', $owner->id);

        $otherOwner = User::factory()->create(['role' => 'operator']);
        $this->withToken($token)->postJson('/api/v1/products', [
            'data' => [
                'attributes' => ['product' => 'Misassigned', 'price' => 1, 'status' => 'A'],
                'relationships' => ['user' => ['data' => ['id' => $otherOwner->id]]],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('data.relationships.user.data.id');

        $manager = User::factory()->create(['role' => 'mill_manager', 'is_manager' => true]);
        $managerToken = $this->tokenFor($manager);
        $this->withToken($managerToken)->postJson('/api/v1/products', [
            'data' => [
                'attributes' => ['product' => 'Manager created', 'price' => 2, 'status' => 'A'],
                'relationships' => ['user' => ['data' => ['id' => $otherOwner->id]]],
            ],
        ])->assertCreated()->assertJsonPath('data.relationships.author.data.id', $otherOwner->id);

        $phone = Product::where('name', 'Phone Case')->firstOrFail();
        Product::factory()->for($owner)->create(['name' => 'Phone Pro', 'price' => 99, 'status' => 'active']);
        Product::factory()->for($owner)->create(['name' => 'Rice Bag', 'price' => 15, 'status' => 'inactive']);

        $this->withToken($token)->getJson('/api/v1/products?status=active&product=*Phone*&sort=-price&include=author,details')
            ->assertOk()
            ->assertJsonPath('data.0.attributes.product', 'Phone Pro')
            ->assertJsonPath('data.1.attributes.product', 'Phone Case')
            ->assertJsonMissingPath('data.1.attributes.description')
            ->assertJsonPath('data.1.relationships.author.data.id', $owner->id)
            ->assertJsonPath('data.1.includes.attributes.name', $owner->name)
            ->assertJsonPath('data.1.includes.attributes.email', $owner->email)
            ->assertJsonPath('meta.total', 2);

        $this->withToken($token)->getJson('/api/v1/products/'.$phone->id)
            ->assertOk()
            ->assertJsonPath('data.attributes.description', 'Protective case')
            ->assertJsonPath('data.relationships.author.links.self', route('authors.show', ['author' => $owner->id]));

        $this->withToken($token)->getJson('/api/v1/products?include=unknown')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('include');

        $this->withToken($token)->patchJson('/api/v1/products/'.$phone->id, [
            'data' => ['attributes' => ['status' => 'inactive']],
        ])
            ->assertOk()
            ->assertJsonPath('data.attributes.status', 'inactive');
        $this->assertSame('Phone Case', $phone->fresh()->name);

        $this->withToken($token)->patchJson('/api/v1/products/'.$phone->id, [
            'data' => ['relationships' => ['user' => ['data' => ['id' => $otherOwner->id]]]],
        ])->assertUnprocessable()->assertJsonValidationErrors('data.relationships.user.data.id');

        $this->withToken($managerToken)->patchJson('/api/v1/products/'.$phone->id, [
            'data' => ['relationships' => ['user' => ['data' => ['id' => $otherOwner->id]]]],
        ])->assertOk()->assertJsonPath('data.relationships.author.data.id', $otherOwner->id);

        $this->withToken($managerToken)->putJson('/api/v1/products/'.$phone->id, [
            'data' => [
                'attributes' => [
                    'product' => 'Replacement Case',
                    'description' => 'Replacement description',
                    'price' => 31,
                    'status' => 'active',
                ],
                'relationships' => ['user' => ['data' => ['id' => $owner->id]]],
            ],
        ])->assertOk()->assertJsonPath('data.attributes.product', 'Replacement Case');

        $this->withToken($managerToken)->putJson('/api/v1/products/'.$phone->id, [
            'data' => ['attributes' => ['product' => 'Incomplete']],
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'data.attributes.description',
            'data.attributes.price',
            'data.attributes.status',
            'data.relationships.user.data.id',
        ]);

        $this->withToken($token)->deleteJson('/api/v1/products/'.$phone->id)
            ->assertOk()
            ->assertJsonPath('message', 'Product successfully deleted');
        $this->assertDatabaseMissing('products', ['id' => $phone->id]);
        $this->withToken($token)->deleteJson('/api/v1/products/'.$phone->id)->assertNotFound();
    }

    public function test_product_resource_returns_paginated_jsonapi_payload_and_404_for_missing_product(): void
    {
        $owner = User::factory()->create(['role' => 'operator']);
        $token = $this->tokenFor($owner);

        Product::factory()->count(31)->for($owner)->create();

        $firstPage = $this->withToken($token)->getJson('/api/v1/products')->assertOk();
        $firstPage->assertJsonCount(15, 'data')
            ->assertJsonPath('data.0.type', 'product')
            ->assertJsonPath('data.0.relationships.author.data.type', 'user')
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 31)
            ->assertJsonPath('meta.current_page', 1);
        $this->assertNotNull($firstPage->json('links.next'));

        $this->withToken($token)->getJson('/api/v1/products?page=2')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.current_page', 2);

        $this->withToken($token)->getJson('/api/v1/products/'.$firstPage->json('data.0.id'))
            ->assertOk()
            ->assertJsonPath('data.type', 'product');

        $this->withToken($token)->getJson('/api/v1/products/999999')
            ->assertNotFound();
    }

    public function test_authors_endpoints_list_product_owners_and_return_one_author(): void
    {
        $owner = User::factory()->create(['role' => 'operator']);
        User::factory()->create(['role' => 'operator']);
        Product::factory()->for($owner)->create();
        Product::factory()->for($owner)->create(['name' => 'Second author product']);
        $token = $this->tokenFor($owner);

        $authors = $this->withToken($token)->getJson('/api/v1/authors')->assertOk();
        $authors->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'user')
            ->assertJsonPath('data.0.id', $owner->id)
            ->assertJsonPath('data.0.attributes.email', $owner->email)
            ->assertJsonPath('data.0.links.self', route('authors.show', ['author' => $owner->id]));

        $filteredAuthors = $this->withToken($token)->getJson('/api/v1/authors?name=*'.$owner->name.'*&sort=-name')->assertOk();
        $filteredAuthors->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $owner->id);

        $authorsWithProductsFromIndex = $this->withToken($token)->getJson('/api/v1/authors?include=products')->assertOk();
        $this->assertCount(2, $authorsWithProductsFromIndex->json('data.0.includes'));

        $authorsWithProducts = $this->withToken($token)->getJson('/api/v1/authors/'.$owner->id.'?include=products')
            ->assertOk();
        $this->assertCount(2, $authorsWithProducts->json('data.includes'));
        $this->assertSame('product', $authorsWithProducts->json('data.includes.0.type'));

        $this->withToken($token)->getJson('/api/v1/authors/'.$owner->id)
            ->assertOk()
            ->assertJsonPath('data.id', $owner->id)
            ->assertJsonPath('data.type', 'user');
    }

    public function test_product_filters_ignore_unapproved_sort_columns(): void
    {
        $user = User::factory()->create(['role' => 'operator']);

        $this->withToken($this->tokenFor($user))
            ->getJson('/api/v1/products?sort=password')
            ->assertOk();
    }

    public function test_product_filters_support_multiple_statuses_and_date_ranges(): void
    {
        $owner = User::factory()->create(['role' => 'operator']);
        $token = $this->tokenFor($owner);

        Product::factory()->for($owner)->create([
            'name' => 'Alpha rice',
            'status' => 'A',
            'created_at' => '2026-01-15 09:00:00',
            'updated_at' => '2026-03-15 09:00:00',
        ]);
        Product::factory()->for($owner)->create([
            'name' => 'Crab flour',
            'status' => 'H',
            'created_at' => '2026-02-10 09:00:00',
            'updated_at' => '2026-02-10 09:00:00',
        ]);
        Product::factory()->for($owner)->create([
            'name' => 'Oat flour',
            'status' => 'X',
            'created_at' => '2026-03-10 09:00:00',
            'updated_at' => '2026-03-10 09:00:00',
        ]);

        $this->withToken($token)->getJson('/api/v1/products?status=A,H')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->withToken($token)->getJson('/api/v1/products?product=*ab*')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.product', 'Crab flour');

        $this->withToken($token)->getJson('/api/v1/products?createdAt=2026-01-01,2026-02-28')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->withToken($token)->getJson('/api/v1/products?updatedAt=2026-02-10')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->withToken($token)->getJson('/api/v1/products?createdAt=not-a-date')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('createdAt');
    }

    public function test_product_ownership_and_nested_product_ownership_are_enforced(): void
    {
        $owner = User::factory()->create(['role' => 'operator']);
        $other = User::factory()->create(['role' => 'operator']);
        $product = Product::factory()->for($owner)->create();

        $this->withToken($this->tokenFor($other))
            ->patchJson('/api/v1/products/'.$product->id, ['data' => ['attributes' => ['product' => 'Stolen']]])
            ->assertForbidden();

        $this->withToken($this->tokenFor($other))
            ->patchJson('/api/v1/users/'.$other->id.'/products/'.$product->id, ['name' => 'Stolen'])
            ->assertNotFound();
    }

    public function test_owner_can_manage_only_their_nested_products(): void
    {
        $owner = User::factory()->create(['role' => 'operator']);
        $token = $this->tokenFor($owner);
        $otherOwner = User::factory()->create(['role' => 'operator']);
        $this->withToken($token)->postJson('/api/v1/users/'.$otherOwner->id.'/products', [
            'data' => ['attributes' => ['product' => 'Wrong owner', 'price' => 1, 'status' => 'A']],
        ])->assertUnprocessable()->assertJsonValidationErrors('user');

        $created = $this->withToken($token)->postJson('/api/v1/users/'.$owner->id.'/products', [
            'data' => [
                'type' => 'products',
                'attributes' => [
                    'product' => 'Nested product',
                    'description' => 'Owned by this user',
                    'price' => 20,
                    'status' => 'active',
                ],
            ],
        ])->assertCreated();

        $productId = $created->json('data.id');
        $this->withToken($token)->getJson('/api/v1/users/'.$owner->id.'/products')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.product', 'Nested product')
            ->assertJsonMissingPath('data.0.attributes.description');

        Product::factory()->for($owner)->create(['name' => 'Inactive nested', 'status' => 'inactive']);
        Product::factory()->for(User::factory()->create())->create(['name' => 'Another owner product', 'status' => 'active']);

        $this->withToken($token)->getJson('/api/v1/users/'.$owner->id.'/products?status=active')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.product', 'Nested product');

        $this->withToken($token)->patchJson('/api/v1/users/'.$owner->id.'/products/'.$productId, [
            'data' => ['attributes' => ['product' => 'Renamed']],
        ])
            ->assertOk()
            ->assertJsonPath('data.attributes.product', 'Renamed');

        $managerToken = $this->tokenFor(User::factory()->create(['role' => 'mill_manager', 'is_manager' => true]));
        $this->withToken($managerToken)->putJson('/api/v1/users/'.$owner->id.'/products/'.$productId, [
            'data' => [
                'attributes' => ['product' => 'Replaced', 'description' => 'Replaced description', 'price' => 22, 'status' => 'active'],
                'relationships' => ['user' => ['data' => ['id' => $owner->id]]],
            ],
        ])->assertOk()->assertJsonPath('data.attributes.product', 'Replaced');

        $this->withToken($token)->deleteJson('/api/v1/users/'.$owner->id.'/products/'.$productId)->assertOk();
        $this->assertDatabaseMissing('products', ['id' => $productId]);
    }

    public function test_role_or_password_changes_revoke_all_old_jwts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subject = User::factory()->create(['role' => 'mill_manager']);
        $oldSubjectToken = $this->tokenFor($subject);
        $adminToken = $this->tokenFor($admin);

        $this->withToken($adminToken)->patchJson('/api/v1/users/'.$subject->id, [
            'data' => ['attributes' => ['isManager' => false]],
        ])
            ->assertOk()
            ->assertJsonPath('data.attributes.role', 'operator')
            ->assertJsonPath('data.attributes.isManager', false);

        $this->withToken($oldSubjectToken)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->assertSame(1, $subject->fresh()->token_version);
    }

    public function test_jwt_abilities_distinguish_operators_and_managers(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_manager' => false]);
        $manager = User::factory()->create(['role' => 'mill_manager', 'is_manager' => true]);

        $operatorAbilities = $operator->apiTokenAbilities();
        $managerAbilities = $manager->apiTokenAbilities();
        $this->assertContains('product:own:update', $operatorAbilities);
        $this->assertNotContains('product:update', $operatorAbilities);
        $this->assertContains('product:update', $managerAbilities);
        $this->assertContains('user:delete', $managerAbilities);

        $product = Product::factory()->for($operator)->create();
        $managerToken = $this->tokenFor($manager);
        $this->withToken($managerToken)->patchJson('/api/v1/products/'.$product->id, [
            'data' => ['attributes' => ['status' => 'H']],
        ])->assertOk();
    }

    public function test_admin_can_create_read_replace_and_delete_users_without_exposing_passwords(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $this->tokenFor($admin);

        $created = $this->withToken($token)->postJson('/api/v1/users', [
            'data' => ['attributes' => [
                'name' => 'Created Operator',
                'email' => 'created@example.test',
                'password' => 'password123',
                'isManager' => false,
            ]],
        ])->assertCreated()->assertJsonPath('data.attributes.role', 'operator')
            ->assertJsonPath('data.attributes.isManager', false)
            ->assertJsonMissingPath('data.attributes.password');

        $userId = $created->json('data.id');
        $this->assertTrue(password_verify('password123', User::findOrFail($userId)->password));

        $this->withToken($token)->getJson('/api/v1/users?include=products')
            ->assertOk()
            ->assertJsonPath('data.0.id', $admin->id);

        $this->withToken($token)->putJson('/api/v1/users/'.$userId, [
            'data' => ['attributes' => [
                'name' => 'Replaced Operator',
                'email' => 'replaced@example.test',
                'isManager' => false,
                'password' => 'password456',
            ]],
        ])->assertOk()->assertJsonPath('data.attributes.name', 'Replaced Operator');

        $this->withToken($token)->deleteJson('/api/v1/users/'.$userId)->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    private function tokenFor(User $user): string
    {
        return JWTAuth::fromUser($user);
    }
}
