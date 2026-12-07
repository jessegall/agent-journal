<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Domain\Chat\Models\ActivityMark;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ActivityMark records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ActivityMark>
 *
 * @method ActivityMarkResolver<ActivityMark> one(string $id)
 * @method ActivityMarkResolver<Option<ActivityMark>> option(string $id)
 * @method ActivityMarkResolver collection(string ...$ids)
 * @method ActivityMarkResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method ActivityMarkResolver<Collection<int, ActivityMark>> collection(string ...$ids)
 * @phpstan-method ActivityMarkResolver<LengthAwarePaginator<int, ActivityMark>> paginator(RecordPage $page, string ...$ids)
 */
class ActivityMarkResolver extends ModelResolver
{
    /**
     * @return class-string<ActivityMark>
     */
    public static function modelClass(): string
    {
        return ActivityMark::class;
    }
}
