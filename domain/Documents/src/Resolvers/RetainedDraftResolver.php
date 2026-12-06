<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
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
 * @implements ResolvesRecordsContract<RetainedDraft>
 *
 * @method static ScopedRecords<RetainedDraft, RetainedDraftResolver<RetainedDraft> & RecordResolver<RetainedDraft>, RetainedDraftResolver<Option<RetainedDraft>> & OptionResolver<RetainedDraft>, RetainedDraftResolver<Collection<int, RetainedDraft>> & CollectionResolver<RetainedDraft>, RetainedDraftResolver<LengthAwarePaginator<int, RetainedDraft>> & PaginatorResolver<RetainedDraft>> forRecovery(string $id)
 */
class RetainedDraftResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use RetainedDraftResolverMakers<T>
     */
    use RetainedDraftResolverMakers;

    /**
     * The draft with this id, its own discarded state included, as recovery reads it.
     *
     * @return ScopedRecords<RetainedDraft, RetainedDraftResolver<RetainedDraft> & RecordResolver<RetainedDraft>, RetainedDraftResolver<Option<RetainedDraft>> & OptionResolver<RetainedDraft>, RetainedDraftResolver<Collection<int, RetainedDraft>> & CollectionResolver<RetainedDraft>, RetainedDraftResolver<LengthAwarePaginator<int, RetainedDraft>> & PaginatorResolver<RetainedDraft>>
     */
    protected static function scopeForRecovery(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forRecovery()->whereKey($id));
    }
}
