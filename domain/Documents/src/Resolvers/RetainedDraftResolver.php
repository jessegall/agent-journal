<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Models\RetainedDraft;
use Domain\Documents\Resolvers\Scopes\RetainedDraftResolverScopes;
use Exception;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use RetainedDraftResolverScopes;

    /**
     * @return class-string<RetainedDraft>
     */
    public static function modelClass(): string
    {
        return RetainedDraft::class;
    }

    /**
     * The RetainedDraft of the id; a missing one is refused by name.
     *
     * @return RetainedDraftResolver<RetainedDraft>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The RetainedDraft of the id, or none.
     *
     * @return RetainedDraftResolver<Option<RetainedDraft>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every RetainedDraft of the ids, in key order; a missing one is refused by name.
     *
     * @return RetainedDraftResolver<Collection<int, RetainedDraft>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    protected static function missing(string $id): Exception
    {
        return DraftMissing::unavailable();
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
