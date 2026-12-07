<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\GlobalGroup;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The GlobalGroup records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GlobalGroup>
 *
 * @method GlobalGroupResolver<GlobalGroup> one(string $id)
 * @method GlobalGroupResolver<Option<GlobalGroup>> option(string $id)
 * @method GlobalGroupResolver collection(string ...$ids)
 * @method GlobalGroupResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method GlobalGroupResolver<Collection<int, GlobalGroup>> collection(string ...$ids)
 * @phpstan-method GlobalGroupResolver<LengthAwarePaginator<int, GlobalGroup>> paginator(RecordPage $page, string ...$ids)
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
