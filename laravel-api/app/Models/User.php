<?php

namespace App\Models;

use Database\Factories\UserFactory;
use App\Http\Filters\V1\QueryFilter;
use App\Permissions\V1\Abilities;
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
        'is_manager',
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
            'is_manager' => 'boolean',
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

    public function grainAssessments(): HasMany
    {
        return $this->hasMany(GrainAssessment::class);
    }

    public function millingRecords(): HasMany
    {
        return $this->hasMany(MillingRecord::class);
    }

    public function productionRecords(): HasMany
    {
        return $this->hasMany(ProductionRecord::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'generated_by');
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
        return Abilities::getAbilities($this);
    }
}
