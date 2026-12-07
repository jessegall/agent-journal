<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Models\RetainedDraft;

/**
 * The RetainedDraft records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RetainedDraft>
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
    public static function recoverableWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forRecovery()->whereKey($id));
    }
}
