<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\Generated\RuleProposalRevisionResolverMakers;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\ShellRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<RuleProposalRevision>
 *
 * @method static RuleProposalRevisionResolver<RuleProposalRevision> & RecordResolver<RuleProposalRevision> oneById(string $id)
 * @method static RuleProposalRevisionResolver<Option<RuleProposalRevision>> & OptionResolver<RuleProposalRevision> optionalById(string $id)
 * @method static RuleProposalRevisionResolver<Collection<int, RuleProposalRevision>> & CollectionResolver<RuleProposalRevision> manyById(string ...$ids)
 * @method static RuleProposalRevisionResolver<LengthAwarePaginator<int, RuleProposalRevision>> & PaginatorResolver<RuleProposalRevision> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<RuleProposalRevision, RuleProposalRevisionResolver<RuleProposalRevision> & RecordResolver<RuleProposalRevision>, RuleProposalRevisionResolver<Option<RuleProposalRevision>> & OptionResolver<RuleProposalRevision>, RuleProposalRevisionResolver<Collection<int, RuleProposalRevision>> & CollectionResolver<RuleProposalRevision>, RuleProposalRevisionResolver<LengthAwarePaginator<int, RuleProposalRevision>> & PaginatorResolver<RuleProposalRevision>> replying(ShellRequest $request, int $revision)
 */
class RuleProposalRevisionResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use RuleProposalRevisionResolverMakers<T>
     */
    use RuleProposalRevisionResolverMakers;

    /**
     * The declaration revision that replies to the request's step at this revision.
     *
     * @return ScopedRecordSelection<RuleProposalRevision, RuleProposalRevisionResolver<RuleProposalRevision> & RecordResolver<RuleProposalRevision>, RuleProposalRevisionResolver<Option<RuleProposalRevision>> & OptionResolver<RuleProposalRevision>, RuleProposalRevisionResolver<Collection<int, RuleProposalRevision>> & CollectionResolver<RuleProposalRevision>, RuleProposalRevisionResolver<LengthAwarePaginator<int, RuleProposalRevision>> & PaginatorResolver<RuleProposalRevision>>
     */
    protected static function scopeReplying(ShellRequest $request, int $revision): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->replying($request, $revision));
    }
}
