<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Domain\Chat\Models\ProcessCard;
use Domain\Chat\Resolvers\Generated\ProcessCardResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProcessCard records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProcessCardResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ProcessCard>
 *
 * @method static ProcessCardResolver<ProcessCard> & RecordResolver<ProcessCard> oneById(string $id)
 * @method static ProcessCardResolver<Option<ProcessCard>> & OptionResolver<ProcessCard> optionalById(string $id)
 * @method static ProcessCardResolver<Collection<int, ProcessCard>> & CollectionResolver<ProcessCard> manyById(string ...$ids)
 * @method static ProcessCardResolver<LengthAwarePaginator<int, ProcessCard>> & PaginatorResolver<ProcessCard> pageById(RecordPage $page, string ...$ids)
 */
class ProcessCardResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProcessCardResolverMakers<T>
     */
    use ProcessCardResolverMakers;
}
