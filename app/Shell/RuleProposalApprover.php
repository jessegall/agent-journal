<?php

declare(strict_types=1);

namespace App\Shell;

use App\Actors\ActorReference;
use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Results\ResultFrameFactory;
use App\Processes\Data\ProvenBranch;
use App\Processes\Models\ReaderProof;
use App\Resolvers\Processes\ReaderRevisionResolver;
use App\Resolvers\Shell\ClassificationRuleResolver;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Data\ExitBranch;
use App\Shell\Data\ReaderApproval;
use App\Shell\Data\ShellRule;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\Events\RuleActivated;
use App\Shell\Exceptions\ApprovalRefused;
use App\Shell\Exceptions\ClassificationRuleRefused;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Exceptions\ShellRuleConflict;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\RuleRevision;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\Option;

/**
 * An owner's approval of a proposal's current revision, all in the bus's one transaction: the exact revision, no conflict with Core, module or active project rules, a proof that binds
 * this declaration and reader and covers every exit branch, then the immutable approved revision and the active
 * pointer at the revision the owner expected. Approval grants no permission and starts nothing.
 */
final readonly class RuleProposalApprover
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ClassificationRuleResolver $rule,

        // ----------[ Dependencies ]----------

        private ShellRuleRegistry $rules,
        private ProjectRuleReader $projectRules,
        private ResultFrameFactory $replies,
        private AgentTextRenderer $texts,

    ) {}

    /**
     * @throws RuleProposalRefused
     * @throws ApprovalRefused
     * @throws ClassificationRuleRefused
     * @throws RequestTransitionRefused
     */
    public function approve(RuleProposal $proposal, OwnerApproval $approval, ActorReference $approver): ApprovalReceipt
    {
        $declaration = $this->reviewableDeclaration($proposal, $approval);
        $classification = $this->classificationFor($proposal, $declaration, $approval);
        $request = $proposal->shellRequest;

        $approved = $this->approvedRevision($proposal, $declaration, $approval, $approver);
        $this->activateProposal($proposal, $classification, $approved, $approval);
        $this->approveRequest($request, $declaration->payload);

        $this->replies->afterCommit(RuleActivated::forRevision($approved, $approval->reason));

        return ApprovalReceipt::of($approved);
    }

    /**
     * The rule's next revision in the project, as the owner approved it.
     */
    private function approvedRevision(
        RuleProposal $proposal,
        RuleProposalRevision $declaration,
        OwnerApproval $approval,
        ActorReference $approver,
    ): RuleRevision {
        $number = $proposal->nextRuleRevisionNumber($declaration->payload);

        return $proposal->project->createRuleRevision($declaration, $approver, $approval->readers, [], $number);
    }

    /**
     * The rule must fit beside Core's and modules' rules and the project's other active rules; its own earlier
     * revision is the one it replaces.
     *
     * @throws ApprovalRefused
     */
    private function checkConflicts(ShellRule $rule): void
    {
        $revisions = $this->projectRules->activeRevisions();
        $active = array_map(fn (RuleRevision $revision) => $revision->payload, $revisions);
        $others = collect($active)->reject(fn (ShellRule $other) => $other->isSameRuleAs($rule))->values()->all();

        try {
            $this->rules->withRules(...[...$others, $rule]);
        } catch (ShellRuleConflict $conflict) {
            throw ApprovalRefused::conflict($conflict, $this->texts);
        }
    }

    /**
     * @param  list<ReaderApproval>  $readers
     *
     * @throws ApprovalRefused
     */
    private function assertReaders(ShellRule $rule, RuleProposalRevision $declaration, array $readers): void
    {
        if (! $rule->hasContract()) {
            if ($this->hasReaderDeclarations($readers)) {
                throw ApprovalRefused::readerWithoutContract($rule->id);
            }

            return;
        }

        if ($this->hasAmbiguousReader($readers)) {
            throw ApprovalRefused::proofMissing($rule->id);
        }

        $reader = ReaderRevisionResolver::one($readers[0]->readerRevisionId)->resolve();
        $proofs = $reader->getReaderProofs([$readers[0]->proofId]);
        $found = Option::fromValue($proofs->first());

        $matching = $found->filter(fn (ReaderProof $candidate) => $this->provesSameDeclaration($candidate, $declaration));
        $mismatch = ApprovalRefused::proofMismatch($readers[0]->proofId);
        $proof = $matching->getOrThrow($mismatch);

        $covered = array_map(fn (ProvenBranch $branch) => $branch->status, $proof->proven_branches->items());
        $admitted = array_map(fn (ExitBranch $branch) => $branch->status, $rule->contracts[0]->exits->branches);

        if ($this->hasUncoveredCommands($admitted, $covered)) {
            throw ApprovalRefused::branchesUnproven($proof->id);
        }
    }

    /**
     * A proof binds the declaration it was made for: this revision, or an earlier one with the same payload, as a
     * restored declaration has.
     */
    private function provesSameDeclaration(ReaderProof $proof, RuleProposalRevision $declaration): bool
    {
        if ($this->isProofOfRevision($proof, $declaration)) {
            return true;
        }

        $proof->assertHasProposalRevision();
        $proven = $proof->proposalRevision;

        return $proven->payload->digest() === $declaration->payload->digest();
    }

    private function reviewableDeclaration(RuleProposal $proposal, OwnerApproval $approval): RuleProposalRevision
    {
        $proposal->assertReviewable($approval->expectedRevision);
        $proposal->loadMissing('project');
        $declaration = $proposal->revisions()->numbered($proposal->current_revision)->sole();
        $rule = $declaration->payload;
        $this->checkConflicts($rule);
        $this->assertReaders($rule, $declaration, $approval->readers);

        return $declaration;
    }

    private function activateProposal(
        RuleProposal $proposal,
        ClassificationRule $classification,
        RuleRevision $approved,
        OwnerApproval $approval,
    ): void {
        $classification->activate($approved, $approval->expectedActiveRevision);
        $proposal->approve();
    }

    private function approveRequest(ShellRequest|null $request, ShellRule $rule): void
    {
        if ($request === null) {
            return;
        }

        if ($rule->hasContract()) {
            $request->approve();

            return;
        }

        $request->approveOrdinary();
    }

    private function classificationFor(
        RuleProposal $proposal,
        RuleProposalRevision $declaration,
        OwnerApproval $approval,
    ): ClassificationRule {
        $existing = $this->rule->forRule($proposal->project, $declaration->payload)->optional()->resolve();
        $classification = $existing->getOrCall(fn (): ClassificationRule => $proposal->project->createClassificationRule($declaration->payload));
        $classification->assertExpectedRevision($approval->expectedActiveRevision);

        return $classification;
    }

    /**
     * @param  array<array-key, mixed>  $readers
     *
     * @phpstan-assert-if-true !array{} $readers
     */
    private function hasReaderDeclarations(array $readers): bool
    {
        return $readers !== [];
    }

    /** @param  array<array-key, mixed>  $readers */
    private function hasAmbiguousReader(array $readers): bool
    {
        return count($readers) !== 1;
    }

    /**
     * @param  array<array-key, mixed>  $admitted
     * @param  array<array-key, mixed>  $covered
     */
    private function hasUncoveredCommands(array $admitted, array $covered): bool
    {
        return array_diff($admitted, $covered) !== [];
    }

    private function isProofOfRevision(
        \App\Processes\Models\ReaderProof $proof,
        \App\Shell\Models\RuleProposalRevision $declaration,
    ): bool
    {
        return $proof->rule_proposal_revision_id === $declaration->id;
    }
}
