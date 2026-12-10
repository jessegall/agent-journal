<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Shell;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Dtos\Support\ProposalRequestSelection;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use PhpOption\Option;
use App\Deprecated\Resolvers\Shell\RuleProposalResolver;

/**
 * The rule proposal an author's request made in the project; none before it.
 *
 * @extends AbstractResolver<Option<RuleProposal>>
 *
 * @deprecated
 */
final class RequestedProposalResolver extends AbstractResolver
{
    /**
     * @param  RuleProposalResolver<Option<RuleProposal>>  $proposal
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly RuleProposalResolver $proposal,

        // ----------[ Dependencies ]----------

        private readonly ProposalRequestSelection $page,

    ) {}

    /**
     * The resolver of the proposal this author's request made in the project.
     */
    public static function of(Project $project, ActorReference $author, string $requestId): self
    {
        $selection = new ProposalRequestSelection($project->id, $author, $requestId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<RuleProposal>
     */
    protected function resolveValue(): Option
    {
        return $this->proposal->requestedInProject($this->page->projectId, $this->page->author, $this->page->requestId)->resolve();
    }
}
