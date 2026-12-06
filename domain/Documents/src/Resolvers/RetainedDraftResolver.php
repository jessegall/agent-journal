<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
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
 * @implements SubjectResolver<RetainedDraft>
 *
 * @method static RetainedDraftResolver<RetainedDraft> & RecordResolver<RetainedDraft> oneById(string $id)
 * @method static RetainedDraftResolver<Option<RetainedDraft>> & OptionResolver<RetainedDraft> optionalById(string $id)
 * @method static RetainedDraftResolver<Collection<int, RetainedDraft>> & CollectionResolver<RetainedDraft> manyById(string ...$ids)
 * @method static RetainedDraftResolver<LengthAwarePaginator<int, RetainedDraft>> & PaginatorResolver<RetainedDraft> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<RetainedDraft, RetainedDraftResolver<RetainedDraft> & RecordResolver<RetainedDraft>, RetainedDraftResolver<Option<RetainedDraft>> & OptionResolver<RetainedDraft>, RetainedDraftResolver<Collection<int, RetainedDraft>> & CollectionResolver<RetainedDraft>, RetainedDraftResolver<LengthAwarePaginator<int, RetainedDraft>> & PaginatorResolver<RetainedDraft>> recoverableWithId(string $id)
 */
class RetainedDraftResolver extends ModelResolver implements SubjectResolver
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
