<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Actors\ActorReference;
use App\Projects\Models\Project;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\Generated\RuleProposalResolverMakers;
use App\Shell\Models\RuleProposal;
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
 * The RuleProposal records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in RuleProposalResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<RuleProposal>
 *
 * @method static RuleProposalResolver<RuleProposal> & RecordResolver<RuleProposal> oneById(string $id)
 * @method static RuleProposalResolver<Option<RuleProposal>> & OptionResolver<RuleProposal> optionalById(string $id)
 * @method static RuleProposalResolver<Collection<int, RuleProposal>> & CollectionResolver<RuleProposal> manyById(string ...$ids)
 * @method static RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>> & PaginatorResolver<RuleProposal> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<RuleProposal, RuleProposalResolver<RuleProposal> & RecordResolver<RuleProposal>, RuleProposalResolver<Option<RuleProposal>> & OptionResolver<RuleProposal>, RuleProposalResolver<Collection<int, RuleProposal>> & CollectionResolver<RuleProposal>, RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>> & PaginatorResolver<RuleProposal>> requestedBy(Project $project, ActorReference $author, string $requestId)
 * @method static ScopedRecordSelection<RuleProposal, RuleProposalResolver<RuleProposal> & RecordResolver<RuleProposal>, RuleProposalResolver<Option<RuleProposal>> & OptionResolver<RuleProposal>, RuleProposalResolver<Collection<int, RuleProposal>> & CollectionResolver<RuleProposal>, RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>> & PaginatorResolver<RuleProposal>> forShellRequest(string $requestId)
 * @method static ScopedRecordSelection<RuleProposal, RuleProposalResolver<RuleProposal> & RecordResolver<RuleProposal>, RuleProposalResolver<Option<RuleProposal>> & OptionResolver<RuleProposal>, RuleProposalResolver<Collection<int, RuleProposal>> & CollectionResolver<RuleProposal>, RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>> & PaginatorResolver<RuleProposal>> forShellRequestUpTo(string $requestId, int $limit)
 */
class RuleProposalResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use RuleProposalResolverMakers<T>
     */
    use RuleProposalResolverMakers;

    /**
     * The proposal this author's request made in the project; none before it.
     *
     * @return ScopedRecordSelection<RuleProposal, RuleProposalResolver<RuleProposal> & RecordResolver<RuleProposal>, RuleProposalResolver<Option<RuleProposal>> & OptionResolver<RuleProposal>, RuleProposalResolver<Collection<int, RuleProposal>> & CollectionResolver<RuleProposal>, RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>> & PaginatorResolver<RuleProposal>>
     */
    protected static function scopeRequestedBy(
        Project $project,
        ActorReference $author,
        string $requestId,
    ): ScopedRecordSelection {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inProject($project->id)
            ->requestedBy($author, $requestId));
    }

    /**
     * The request's rule proposal.
     *
     * @return ScopedRecordSelection<RuleProposal, RuleProposalResolver<RuleProposal> & RecordResolver<RuleProposal>, RuleProposalResolver<Option<RuleProposal>> & OptionResolver<RuleProposal>, RuleProposalResolver<Collection<int, RuleProposal>> & CollectionResolver<RuleProposal>, RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>> & PaginatorResolver<RuleProposal>>
     */
    protected static function scopeForShellRequest(string $requestId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofShellRequest($requestId));
    }

    /**
     * The request's rule proposals, at most the limit.
     *
     * @return ScopedRecordSelection<RuleProposal, RuleProposalResolver<RuleProposal> & RecordResolver<RuleProposal>, RuleProposalResolver<Option<RuleProposal>> & OptionResolver<RuleProposal>, RuleProposalResolver<Collection<int, RuleProposal>> & CollectionResolver<RuleProposal>, RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>> & PaginatorResolver<RuleProposal>>
     */
    protected static function scopeForShellRequestUpTo(string $requestId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofShellRequest($requestId)->limit($limit));
    }
}
