<?php

declare(strict_types=1);

namespace Tests\Fixtures\RelationScopeNames;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A model with a scope named for its relationship, which the check finds, beside one named for a column, which it
 * leaves alone.
 */
final class Note extends Model
{
    /**
     * @return HasMany<Model, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(self::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withLines(Builder $query): void
    {
        $query->with('lines');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withTitle(Builder $query, string $title): void
    {
        $query->where('title', $title);
    }
}
