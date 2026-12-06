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
 * @method RuleProposalResolver one(string $id)
 * @method RuleProposalResolver option(string $id)
 * @method RuleProposalResolver collection(string ...$ids)
 * @method RuleProposalResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection requestedBy(Project $project, ActorReference $author, string $requestId)
 * @method ScopedRecordSelection forShellRequest(string $requestId)
 * @method ScopedRecordSelection forShellRequestUpTo(string $requestId, int $limit)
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

    /**
     * The request's rule proposals, at most the limit.
     *
     * @return ScopedRecordSelection<RuleProposal>
     */
    protected static function scopeForShellRequestUpTo(string $requestId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofShellRequest($requestId)->limit($limit));
    }
}
