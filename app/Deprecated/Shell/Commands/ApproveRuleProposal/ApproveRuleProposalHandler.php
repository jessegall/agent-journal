<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ApproveRuleProposal;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Processes\Data\ProvenBranch;
use App\Deprecated\Processes\Models\ReaderProof;
use App\Deprecated\Resolvers\Shell\RuleProposalResolver;
use App\Deprecated\Shell\ActiveRuleSet;
use App\Deprecated\Shell\Concerns\ResolvesProjectRules;
use App\Deprecated\Shell\Data\ApprovalReceipt;
use App\Deprecated\Shell\Data\ExitBranch;
use App\Deprecated\Shell\Data\ReaderApproval;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\OwnerApproval;
use App\Deprecated\Shell\Events\RuleActivated;
use App\Deprecated\Shell\Exceptions\ApprovalRefused;
use App\Deprecated\Shell\Exceptions\ClassificationRuleRefused;
use App\Deprecated\Shell\Exceptions\RequestTransitionRefused;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\Exceptions\ShellRuleConflict;
use App\Deprecated\Shell\Models\ClassificationRule;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\RuleProposalRevision;
use App\Deprecated\Shell\Models\RuleRevision;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use PhpOption\Option;
use App\Deprecated\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Approves a proposal's current revision: the exact revision, no conflict with Core, module or active project rules,
 * a proof that binds this declaration and reader and covers every exit branch, then the approved revision and the
 * active pointer at the revision the approver expected. Approval grants no permission and starts nothing.
 */
final readonly class ApproveRuleProposalHandler implements CommandHandler
{
    use InteractsWithBus;
    use ResolvesProjectRules;

    /**
     * @param  RuleProposalResolver<RuleProposal>  $proposal
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('project', 'shellRequest')]
        private RuleProposalResolver $proposal,

        // ----------[ Dependencies ]----------

        private ShellRuleRegistry $startupRules,
        private ActiveRuleSet $activeRules,
        private AgentTextRenderer $texts,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, ApprovalReceipt>
     *
     * @throws RuleProposalRefused
     * @throws ApprovalRefused
     * @throws ClassificationRuleRefused
     * @throws RequestTransitionRefused
     */
    public function handle(ApproveRuleProposalCommand $command): Generator
    {
        $proposal = $this->proposal->byId($command->proposalId)->resolve();

        $approval = $command->approval;

        $declaration = $this->reviewableDeclaration($proposal, $approval);
        $classification = $this->classificationFor($proposal, $declaration, $approval);
        $approved = $this->approvedRevision($proposal, $declaration, $approval, $command->actor());

        $this->activateProposal($proposal, $classification, $approved, $approval);
        $this->approveRequest($proposal->shellRequest, $declaration->payload);

        yield $this->afterCommit(RuleActivated::forRevision($approved, $approval->reason));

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
    private function validateConflicts(ShellRule $rule): void
    {
        $revisions = $this->activeRuleRevisions();
        $active = array_map(fn (RuleRevision $revision) => $revision->payload, $revisions);
        $others = collect($active)->reject(fn (ShellRule $other) => $other->isSameRuleAs($rule))->values()->all();

        try {
            $this->startupRules->withRules(...[...$others, $rule]);
        } catch (ShellRuleConflict $conflict) {
            throw ApprovalRefused::conflict($conflict, $this->texts);
        }
    }

    /**
     * @param  list<ReaderApproval>  $readers
     *
     * @throws ApprovalRefused
     */
    private function assertReaders(
        RuleProposal $proposal,
        ShellRule $rule,
        RuleProposalRevision $declaration,
        array $readers,
    ): void {
        if (! $rule->hasContract()) {
            if ($this->hasReaderDeclarations($readers)) {
                throw ApprovalRefused::readerWithoutContract($rule->id);
            }

            return;
        }

        if ($this->hasAmbiguousReader($readers)) {
            throw ApprovalRefused::proofMissing($rule->id);
        }

        $proposal->assertHasShellRequest();
        $reader = $proposal->shellRequest->getReaderRevision($readers[0]->readerRevisionId);
        $proofs = $reader->getReaderProofs([$readers[0]->proofId]);
        $found = Option::fromValue($proofs->first());

        $matching = $found->filter(
            fn (ReaderProof $candidate) => $this->provesSameDeclaration($candidate, $declaration),
        );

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

        $proven = $proof->proposalRevision;

        return $proven->payload->digest() === $declaration->payload->digest();
    }

    private function reviewableDeclaration(RuleProposal $proposal, OwnerApproval $approval): RuleProposalRevision
    {
        $proposal->assertReviewable($approval->expectedRevision);
        $declaration = $proposal->revisions()->numbered($proposal->current_revision)->sole();
        $rule = $declaration->payload;
        $this->validateConflicts($rule);
        $this->assertReaders($proposal, $rule, $declaration, $approval->readers);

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
        $payload = $declaration->payload;
        $project = $proposal->project;
        $existing = $project->classificationOf($payload);

        $classification = $existing->getOrCall(
            fn (): ClassificationRule => $project->createClassificationRule($payload),
        );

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

    /**
     * @param  array<array-key, mixed>  $readers
     */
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
        ReaderProof $proof,
        RuleProposalRevision $declaration,
    ): bool {
        return $proof->rule_proposal_revision_id === $declaration->id;
    }
}
