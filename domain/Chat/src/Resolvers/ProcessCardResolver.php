<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Domain\Chat\Models\ProcessCard;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProcessCard records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProcessCard>
 *
 * @method ProcessCardResolver<ProcessCard> one(string $id)
 * @method ProcessCardResolver<Option<ProcessCard>> option(string $id)
 * @method ProcessCardResolver collection(string ...$ids)
 * @method ProcessCardResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method ProcessCardResolver<Collection<int, ProcessCard>> collection(string ...$ids)
 * @phpstan-method ProcessCardResolver<LengthAwarePaginator<int, ProcessCard>> paginator(RecordPage $page, string ...$ids)
 */
class ProcessCardResolver extends ModelResolver
{
    /**
     * @return class-string<ProcessCard>
     */
    public static function modelClass(): string
    {
        return ProcessCard::class;
    }
}
