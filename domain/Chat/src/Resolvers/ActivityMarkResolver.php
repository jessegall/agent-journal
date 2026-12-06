<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Chat\Dtos\MarkChange;
use Domain\Chat\Models\ActivityMark;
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
 * @method ActivityMarkResolver one(string $id)
 * @method ActivityMarkResolver option(string $id)
 * @method ActivityMarkResolver collection(string ...$ids)
 * @method ActivityMarkResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forChangedSource(MarkChange $change)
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

    /**
     * The mark already kept for the change's source in its chat, locked for this write; none before its first change.
     *
     * @return ScopedRecordSelection<ActivityMark>
     */
    protected static function scopeForChangedSource(MarkChange $change): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inChat($change->chatId())
            ->forSource($change->source));
    }
}
