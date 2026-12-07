<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Actors\ActorReference;
use App\Projects\Models\Project;
use App\Shell\Models\RuleProposal;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RuleProposal records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RuleProposal>
 *
 * @method RuleProposalResolver<RuleProposal> one(string $id)
 * @method RuleProposalResolver<Option<RuleProposal>> option(string $id)
 * @method RuleProposalResolver collection(string ...$ids)
 * @method RuleProposalResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection requestedBy(Project $project, ActorReference $author, string $requestId)
 * @method ScopedRecordSelection forShellRequest(string $requestId)
 *
 * @phpstan-method RuleProposalResolver<Collection<int, RuleProposal>> collection(string ...$ids)
 * @phpstan-method RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>> paginator(RecordPage $page, string ...$ids)
 */
class RuleProposalResolver extends ModelResolver
{
    /**
     * @return class-string<RuleProposal>
     */
    public static function modelClass(): string
    {
        return RuleProposal::class;
    }

    /**
     * The proposal this author's request made in the project; none before it.
     *
     * @return ScopedRecordSelection<RuleProposal>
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
     * @return ScopedRecordSelection<RuleProposal>
     */
    protected static function scopeForShellRequest(string $requestId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofShellRequest($requestId));
    }
}
