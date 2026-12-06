<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Chat\Dtos\MarkChange;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Resolvers\Generated\ActivityMarkResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ActivityMark records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ActivityMarkResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ActivityMark>
 *
 * @method static ActivityMarkResolver<ActivityMark> & RecordResolver<ActivityMark> oneById(string $id)
 * @method static ActivityMarkResolver<Option<ActivityMark>> & OptionResolver<ActivityMark> optionalById(string $id)
 * @method static ActivityMarkResolver<Collection<int, ActivityMark>> & CollectionResolver<ActivityMark> manyById(string ...$ids)
 * @method static ActivityMarkResolver<LengthAwarePaginator<int, ActivityMark>> & PaginatorResolver<ActivityMark> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ActivityMark, ActivityMarkResolver<ActivityMark> & RecordResolver<ActivityMark>, ActivityMarkResolver<Option<ActivityMark>> & OptionResolver<ActivityMark>, ActivityMarkResolver<Collection<int, ActivityMark>> & CollectionResolver<ActivityMark>, ActivityMarkResolver<LengthAwarePaginator<int, ActivityMark>> & PaginatorResolver<ActivityMark>> forChangedSource(MarkChange $change)
 */
class ActivityMarkResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ActivityMarkResolverMakers<T>
     */
    use ActivityMarkResolverMakers;

    /**
     * The mark already kept for the change's source in its chat, locked for this write; none before its first change.
     *
     * @return ScopedRecordSelection<ActivityMark, ActivityMarkResolver<ActivityMark> & RecordResolver<ActivityMark>, ActivityMarkResolver<Option<ActivityMark>> & OptionResolver<ActivityMark>, ActivityMarkResolver<Collection<int, ActivityMark>> & CollectionResolver<ActivityMark>, ActivityMarkResolver<LengthAwarePaginator<int, ActivityMark>> & PaginatorResolver<ActivityMark>>
     */
    protected static function scopeForChangedSource(MarkChange $change): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inChat($change->chatId())
            ->forSource($change->source));
    }
}
