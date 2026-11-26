<?php

namespace App\Models;

use Database\Factories\UserFactory;
use App\Http\Filters\V1\QueryFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\HasApiTokens;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use Throwable;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'token_version' => 'integer',
        ];
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'abilities' => $this->apiTokenAbilities(),
            'token_version' => (int) $this->token_version,
        ];
    }

    public function tokenCan(string $ability): bool
    {
        $sanctumToken = $this->currentAccessToken();
        if ($sanctumToken !== null) {
            return $sanctumToken->can($ability);
        }

        try {
            $guard = Auth::guard('api');
            if (! $guard->check() || ! $guard->user()?->is($this)) {
                return false;
            }

            $abilities = (array) $guard->payload()->get('abilities', []);
        } catch (Throwable) {
            return false;
        }

        return in_array($ability, $abilities, true)
            && in_array($ability, $this->apiTokenAbilities(), true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isMillManager(): bool
    {
        return $this->role === 'mill_manager';
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Query scope: User::filter($filters) applies the filters sent in the URL.
     */
    public function scopeFilter(Builder $builder, QueryFilter $filters): Builder
    {
        return $filters->apply($builder);
    }

    /**
     * Least-privilege permissions carried in each newly issued JWT or Sanctum token.
     *
     * @return list<string>
     */
    public function apiTokenAbilities(): array
    {
        $abilities = [
            'product:read',
            'product:create',
            'product:own:update',
            'product:own:delete',
            'user:own:read',
            'user:own:update',
        ];

        if ($this->isMillManager() || $this->isAdmin()) {
            $abilities = array_merge($abilities, [
                'product:update',
                'product:delete',
                'user:read',
                'user:create',
                'user:update',
            ]);
        }

        if ($this->isAdmin()) {
            $abilities[] = 'user:delete';
        }

        return array_values(array_unique($abilities));
    }
}
