<?php

declare(strict_types=1);

namespace App\Shell\Commands\ProveReader;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ReaderProof;
use App\Processes\Models\ReaderRevision;
use App\Processes\ReaderProofCheck;
use App\Resolvers\Processes\ReaderRevisionResolver;
use App\Resolvers\Shell\ClassificationRuleResolver;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\ActiveRuleSet;
use App\Shell\Commands\ApproveProvenReader\ApproveProvenReaderCommand;
use App\Shell\Data\ReaderApproval;
use App\Shell\Data\ShellRule;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\Exceptions\ReaderProofFailed;
use App\Shell\Exceptions\ReaderProposalRefused;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;

// ----------[ Scopes ]----------

#[Scoped([
    RuleProposal::class,
    ReaderRevision::class,
], new PredicateScope('ofShellRequest', new Bind('shellRequestId')))]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Proves the request's draft reader against its sample runs, records the proof and moves the request on to the owner's
 * approval, or approves it by the proof when it only adds a reader; a failing check keeps the request awaiting proof
 * and names what failed.
 */
final readonly class ProveReaderHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     * @param  RuleProposalResolver<RuleProposal>  $proposal
     * @param  ReaderRevisionResolver<ReaderRevision>  $revision
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('shellRequestId'), Lock, Load('project')]
        private ShellRequestResolver $request,

        #[Lock]
        private RuleProposalResolver $proposal,

        #[Bind('readerRevisionId')]
        private ReaderRevisionResolver $revision,

        #[Resolver]
        private ClassificationRuleResolver $rule,

        // ----------[ Dependencies ]----------

        private ReaderProofCheck $check,
        private ActiveRuleSet $rules,

    ) {}

    /**
     * @return Generator<int, ApproveProvenReaderCommand, mixed, ReaderProof>
     *
     * @throws ReaderProofFailed
     * @throws ReaderProposalRefused
     * @throws RequestTransitionRefused
     */
    public function handle(ProveReaderCommand $command): Generator
    {
        $request = $this->request->resolve();

        $reader = $this->readerForProof($request);
        $declaration = $this->declarationForProof($request, $reader);
        $branches = $this->check->prove($request, $reader, $declaration->payload->contracts[0], $command->runIds);
        $proof = $reader->createReaderProof($declaration, $branches, $command->actor());

        $request->prove();

        if ($this->isOnlyAddingAReader($declaration->payload)) {
            yield $this->approvalFor($request, $reader, $proof, $declaration->payload);
        }

        return $proof;
    }

    /**
     * Whether the rule lets run exactly what a rule in force already does, so all it adds is how its output is read.
     */
    private function isOnlyAddingAReader(ShellRule $rule): bool
    {
        return array_any(
            $this->rules->registry()->declaredRules(),
            fn (ShellRule $inForce) => $inForce->operation() === $rule->operation()
                && $rule->admitsTheSameAs($inForce),
        );
    }

    /**
     * A proven reader of a command already allowed is approved by its proof: an agent never waits on the owner for
     * how it reads its own output.
     */
    private function approvalFor(
        ShellRequest $request,
        ReaderRevision $reader,
        ReaderProof $proof,
        ShellRule $rule,
    ): ApproveProvenReaderCommand {
        $proposal = $this->proposal->resolve();
        $proposal->loadMissing('project');
        $classification = $this->rule->forRule($proposal->project, $rule)->optional()->resolve();
        $inForce = $classification->map(self::activeRevisionOf(...))->getOrElse(0);

        $proofId = $proof->id;
        $readerId = $reader->id;

        $approval = new OwnerApproval(
            $proposal->current_revision,
            $inForce,
            [ReaderApproval::from(['reader_revision_id' => $readerId, 'proof_id' => $proofId])],
            'Proven on the agent\'s own runs of a command already allowed.',
        );

        return new ApproveProvenReaderCommand($request->id, $readerId, $proofId, $approval);
    }

    private function readerForProof(ShellRequest $request): ReaderRevision
    {
        if (! $request->awaitsProof()) {
            throw ReaderProofFailed::notAwaiting($request->next_step->command);
        }

        return $this->revision->resolve();
    }

    private function declarationForProof(ShellRequest $request, ReaderRevision $reader): RuleProposalRevision
    {
        $declarationRevision = $reader->declaration_revision;

        $noContract = ReaderProposalRefused::noContract($request->id, $declarationRevision);
        $declaration = $request->proposalRevisionReplying($declarationRevision)->getOrThrow($noContract);

        if ($this->hasNoReaderContracts($declaration)) {
            throw $noContract;
        }

        return $declaration;
    }

    private static function activeRevisionOf(ClassificationRule $classification): int
    {
        return $classification->active_revision;
    }

    private function hasNoReaderContracts(\App\Shell\Models\RuleProposalRevision $declaration): bool
    {
        return $declaration->payload->contracts === [];
    }
}
