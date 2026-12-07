<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\GlobalGroup;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\PredicateScope;

/**
 * The GlobalGroup records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GlobalGroup>
 */
class GlobalGroupResolver extends ModelResolver
{
    /**
     * @return class-string<GlobalGroup>
     */
    public static function modelClass(): string
    {
        return GlobalGroup::class;
    }

    /**
     * The journal's own group.
     */
    public function journal(): static
    {
        return $this->within(new PredicateScope('journal'));
    }
}
