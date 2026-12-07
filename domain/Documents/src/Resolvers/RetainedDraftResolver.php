<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Models\RetainedDraft;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RetainedDraft records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RetainedDraft>
 *
 * @method RetainedDraftResolver<RetainedDraft> one(string $id)
 * @method RetainedDraftResolver<Option<RetainedDraft>> option(string $id)
 * @method RetainedDraftResolver collection(string ...$ids)
 * @method RetainedDraftResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection recoverableWithId(string $id)
 *
 * @phpstan-method RetainedDraftResolver<Collection<int, RetainedDraft>> collection(string ...$ids)
 * @phpstan-method RetainedDraftResolver<LengthAwarePaginator<int, RetainedDraft>> paginator(RecordPage $page, string ...$ids)
 */
class RetainedDraftResolver extends ModelResolver
{
    /**
     * @return class-string<RetainedDraft>
     */
    public static function modelClass(): string
    {
        return RetainedDraft::class;
    }

    /**
     * The draft with this id, its own discarded state included, as recovery reads it.
     *
     * @return ScopedRecordSelection<RetainedDraft>
     */
    protected static function scopeRecoverableWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forRecovery()->whereKey($id));
    }
}
