<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Shell\Generated\RuleProposalRevisionResolverMakers;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\ShellRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RuleProposalRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in RuleProposalRevisionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<RuleProposalRevision>
 *
 * @method static ScopedRecords<RuleProposalRevision, RuleProposalRevisionResolver<RuleProposalRevision> & RecordResolver<RuleProposalRevision>, RuleProposalRevisionResolver<Option<RuleProposalRevision>> & OptionResolver<RuleProposalRevision>, RuleProposalRevisionResolver<Collection<int, RuleProposalRevision>> & CollectionResolver<RuleProposalRevision>, RuleProposalRevisionResolver<LengthAwarePaginator<int, RuleProposalRevision>> & PaginatorResolver<RuleProposalRevision>> replying(ShellRequest $request, int $revision)
 */
class RuleProposalRevisionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use RuleProposalRevisionResolverMakers<T>
     */
    use RuleProposalRevisionResolverMakers;

    /**
     * The declaration revision that replies to the request's step at this revision.
     *
     * @return ScopedRecords<RuleProposalRevision, RuleProposalRevisionResolver<RuleProposalRevision> & RecordResolver<RuleProposalRevision>, RuleProposalRevisionResolver<Option<RuleProposalRevision>> & OptionResolver<RuleProposalRevision>, RuleProposalRevisionResolver<Collection<int, RuleProposalRevision>> & CollectionResolver<RuleProposalRevision>, RuleProposalRevisionResolver<LengthAwarePaginator<int, RuleProposalRevision>> & PaginatorResolver<RuleProposalRevision>>
     */
    protected static function scopeReplying(ShellRequest $request, int $revision): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->replying($request, $revision));
    }
}
