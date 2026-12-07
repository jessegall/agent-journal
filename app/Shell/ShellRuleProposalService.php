<?php

declare(strict_types=1);

namespace App\Shell;

use App\Actors\ActorReference;
use App\Projects\Models\Project;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\Dtos\ProposedRule;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Opens rule proposals and adds their revisions: each revision is its own row, and the proposal then makes it current.
 */
final readonly class ShellRuleProposalService
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private RuleProposalResolver $proposal,

    ) {}

    /**
     * The proposal of the author's request id: the one it opened before when it proposed the same payload, otherwise
     * a new one with its first revision.
     *
     * @throws RuleProposalRefused when the request id already proposed another payload
     */
    public function open(
        Project $project,
        ActorReference $author,
        string $requestId,
        ProposedRule $proposed,
        ShellRequest|null $replies = null,
    ): RuleProposal {
        $existingProposal = $this->proposal->requestedBy($project, $author, $requestId)->optional()->resolve();
        $existingProposal->forAll(fn (RuleProposal $proposal) => $proposal->assertSameRequest($proposed));
        $proposal = $existingProposal->getOrCall(fn (): RuleProposal => $project->createRuleProposal($author, $requestId, $proposed, $replies));

        if ($this->hasNoRevision($proposal)) {
            $this->record($proposal, $proposed, $author);
        }

        return $proposal;
    }

    /**
     * The author adds the next revision to the revision they read; an approval of the earlier one no longer fits.
     *
     * @throws RuleProposalRefused
     */
    public function revise(
        RuleProposal $proposal,
        int $expectedRevision,
        ProposedRule $proposed,
        ActorReference $author,
    ): RuleProposalRevision {
        $proposal->assertRevisableAt($expectedRevision);

        return $this->record($proposal, $proposed, $author);
    }

    /**
     * @throws RuleProposalRefused
     */
    private function record(
        RuleProposal $proposal,
        ProposedRule $proposed,
        ActorReference $author,
    ): RuleProposalRevision {
        $proposal->assertAcceptsRevision();
        $revision = $proposal->createRuleProposalRevision($proposed, $author);
        $proposal->adopt($revision, $proposed);

        return $revision;
    }

    private function hasNoRevision(\App\Shell\Models\RuleProposal $proposal): bool
    {
        return $proposal->current_revision === 0;
    }
}
