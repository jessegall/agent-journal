<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Projects\Models\Project;
use App\Resolvers\Shell\Scopes\RuleProposalResolverScopes;
use App\Shell\Models\RuleProposal;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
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
 */
class RuleProposalResolver extends ModelResolver
{
    use RuleProposalResolverScopes;

    /**
     * @return class-string<RuleProposal>
     */
    public static function modelClass(): string
    {
        return RuleProposal::class;
    }

    /**
     * The RuleProposal of the id; a missing one is refused by name.
     *
     * @return RuleProposalResolver<RuleProposal>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The RuleProposal of the id, or none.
     *
     * @return RuleProposalResolver<Option<RuleProposal>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every RuleProposal of the ids, in key order; a missing one is refused by name.
     *
     * @return RuleProposalResolver<Collection<int, RuleProposal>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The proposal this author's request made in the project; none before it.
     *
     * @return ScopedRecordSelection<RuleProposal>
     */
    public static function requestedBy(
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
    public static function forShellRequest(string $requestId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofShellRequest($requestId));
    }
}
