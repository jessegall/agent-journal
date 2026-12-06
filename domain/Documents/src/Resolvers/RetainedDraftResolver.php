<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\TargetResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Models\RetainedDraft;
use Domain\Documents\Resolvers\Generated\RetainedDraftResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RetainedDraft records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in RetainedDraftResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<RetainedDraft>
 *
 * @method RetainedDraftResolver oneById(string $id)
 * @method RetainedDraftResolver optionalById(string $id)
 * @method RetainedDraftResolver manyById(string ...$ids)
 * @method RetainedDraftResolver pageById(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection recoverableWithId(string $id)
 */
class RetainedDraftResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use RetainedDraftResolverMakers<T>
     */
    use RetainedDraftResolverMakers;

    /**
     * The draft with this id, its own discarded state included, as recovery reads it.
     *
     * @return ScopedRecordSelection<RetainedDraft, RetainedDraftResolver<RetainedDraft> & RecordResolver<RetainedDraft>, RetainedDraftResolver<Option<RetainedDraft>> & OptionResolver<RetainedDraft>, RetainedDraftResolver<Collection<int, RetainedDraft>> & CollectionResolver<RetainedDraft>, RetainedDraftResolver<LengthAwarePaginator<int, RetainedDraft>> & PaginatorResolver<RetainedDraft>>
     */
    protected static function scopeRecoverableWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forRecovery()->whereKey($id));
    }
}
