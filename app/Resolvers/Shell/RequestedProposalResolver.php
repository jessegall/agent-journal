<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Actors\ActorReference;
use App\Projects\Models\Project;
use App\Resolvers\Dtos\Support\ProposalRequestSelection;
use App\Shell\Models\RuleProposal;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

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
