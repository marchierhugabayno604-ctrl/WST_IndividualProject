<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Http\Filters\V1\QueryFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'product',
        'name',
        'description',
        'price',
        'status',
        'user_id',
    ];

    protected $appends = ['product'];

    /**
     * The tutorial calls this field `product`; the existing table stores it as `name`.
     * Keep both names usable without changing the applied products migration.
     */
    protected function product(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attributes) => $attributes['name'] ?? null,
            set: fn ($value) => ['name' => $value],
        );
    }

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * A product's author is the user who owns it, stored in user_id.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Query scope: Product::filter($filters) applies the filters sent in the URL.
     */
    public function scopeFilter(Builder $builder, QueryFilter $filters): Builder
    {
        return $filters->apply($builder);
    }
}
