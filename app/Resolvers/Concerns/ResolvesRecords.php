<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginationResolver;
use App\Support\Resolver\RecordResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Every default maker of a subject at once: one, optional, many and page, each by id and in a scope.
 *
 * @template M of Model
 * @template RecordResult of ModelResolver<M>&RecordResolver<M>
 * @template OptionResult of ModelResolver<Option<M>>&OptionResolver<M>
 * @template CollectionResult of ModelResolver<Collection<int, M>>&CollectionResolver<M>
 * @template PaginationResult of ModelResolver<LengthAwarePaginator<int, M>>&PaginationResolver<M>
 *
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesManyById<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesManyInScope<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesOneById<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesOneInScope<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesOptionalById<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesOptionalInScope<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesPageById<M>
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesPageInScope<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesRecords
{
    /**
     * @use ResolvesManyById<M, CollectionResult>
     */
    use ResolvesManyById;

    /**
     * @use ResolvesManyInScope<M, CollectionResult>
     */
    use ResolvesManyInScope;

    /**
     * @use ResolvesOneById<M, RecordResult>
     */
    use ResolvesOneById;

    /**
     * @use ResolvesOneInScope<M, RecordResult>
     */
    use ResolvesOneInScope;

    /**
     * @use ResolvesOptionalById<M, OptionResult>
     */
    use ResolvesOptionalById;

    /**
     * @use ResolvesOptionalInScope<M, OptionResult>
     */
    use ResolvesOptionalInScope;

    /**
     * @use ResolvesPageById<M, PaginationResult>
     */
    use ResolvesPageById;

    /**
     * @use ResolvesPageInScope<M, PaginationResult>
     */
    use ResolvesPageInScope;
}
