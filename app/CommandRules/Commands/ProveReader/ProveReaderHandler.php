<?php

declare(strict_types=1);

namespace App\CommandRules\Commands\ProveReader;

use App\Bus\Contracts\CommandHandler;
use App\CommandRules\ActiveRules;
use App\CommandRules\Data\CommandRule;
use App\CommandRules\Data\OwnerApproval;
use App\CommandRules\Data\ReaderApproval;
use App\CommandRules\Exceptions\ReaderProofFailed;
use App\CommandRules\Exceptions\ReaderProposalRefused;
use App\CommandRules\Exceptions\RequestTransitionRefused;
use App\CommandRules\Models\ClassificationRule;
use App\CommandRules\Models\CommandRequest;
use App\CommandRules\Models\RuleProposal;
use App\CommandRules\Models\RuleProposalRevision;
use App\CommandRules\RuleApprovals;
use App\Processes\Models\ReaderProof;
use App\Processes\Models\ReaderRevision;
use App\Processes\ReaderProofCheck;

/**
 * Proves the request's draft reader against its sample runs, records the proof and moves the request on to the owner's
 * approval; a failing check keeps the request awaiting proof and names what failed.
 */
final readonly class ProveReaderHandler implements CommandHandler
{
    public function __construct(
        private ReaderProofCheck $check,
        private RuleApprovals $approvals,
        private ActiveRules $rules,
    ) {}

    /**
     * @throws ReaderProofFailed
     * @throws ReaderProposalRefused
     * @throws RequestTransitionRefused
     */
    public function handle(ProveReaderCommand $command): string
    {
        $request = CommandRequest::findLockedForChange($command->commandRequestId);

        if (! $request->awaitsProof()) {
            throw ReaderProofFailed::notAwaiting($request->nextStep->command);
        }

        $reader = ReaderRevision::query()
            ->whereKey($command->readerRevisionId)
            ->ofCommandRequest($request->id)
            ->sole();

        $declaration = RuleProposalRevision::query()->answering($request, $reader->declaration_revision)->first();

        if ($declaration === null || $declaration->payload->contracts === []) {
            throw ReaderProposalRefused::noContract($request->id, $reader->declaration_revision);
        }

        $branches = $this->check->prove($request, $reader, $declaration->payload->contracts[0], $command->runIds);
        $proof = ReaderProof::create($reader, $declaration, $branches, $command->dispatchedBy());
        $request->prove();

        if ($this->isOnlyAddingAReader($declaration->payload)) {
            $this->approveAtOnce($request, $reader, $proof, $declaration->payload, $command);
        }

        return $proof->getKey();
    }

    /**
     * Whether the rule lets run exactly what a rule in force already does, so all it adds is how its output is read.
     */
    private function isOnlyAddingAReader(CommandRule $rule): bool
    {
        return array_any(
            $this->rules->registry()->declaredRules(),
            fn (CommandRule $inForce) => $inForce->operation() === $rule->operation()
                && $rule->admitsTheSameAs($inForce),
        );
    }

    /**
     * A proven reader of a command already allowed is approved by its proof: an agent never waits on the owner for
     * how it reads its own output.
     */
    private function approveAtOnce(
        CommandRequest $request,
        ReaderRevision $reader,
        ReaderProof $proof,
        CommandRule $rule,
        ProveReaderCommand $command,
    ): void {
        $proposal = RuleProposal::query()->ofCommandRequest($request->id)->lockForUpdate()->sole();
        $proposal->loadMissing('project');
        $inForce = ClassificationRule::create($proposal->project, $rule)->active_revision;

        $this->approvals->approve($proposal, new OwnerApproval(
            $proposal->current_revision,
            $inForce,
            [ReaderApproval::from(['reader_revision_id' => $reader->id, 'proof_id' => $proof->id])],
            'Proven on the agent\'s own runs of a command already allowed.',
        ), $command->dispatchedBy());
    }
}
