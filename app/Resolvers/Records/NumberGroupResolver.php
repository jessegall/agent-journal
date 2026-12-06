<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\NumberGroup;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Records\Generated\NumberGroupResolverMakers;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The NumberGroup records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in NumberGroupResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<NumberGroup>
 *
 * @method static NumberGroupResolver<NumberGroup> & RecordResolver<NumberGroup> oneById(string $id)
 * @method static NumberGroupResolver<Option<NumberGroup>> & OptionResolver<NumberGroup> optionalById(string $id)
 * @method static NumberGroupResolver<Collection<int, NumberGroup>> & CollectionResolver<NumberGroup> manyById(string ...$ids)
 * @method static NumberGroupResolver<LengthAwarePaginator<int, NumberGroup>> & PaginatorResolver<NumberGroup> pageById(RecordPage $page, string ...$ids)
 */
class NumberGroupResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use NumberGroupResolverMakers<T>
     */
    use NumberGroupResolverMakers;
}
