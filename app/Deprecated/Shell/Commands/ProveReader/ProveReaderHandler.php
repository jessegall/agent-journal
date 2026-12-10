<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ProveReader;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Dtos\ProofSample;
use App\Deprecated\Processes\Models\ReaderProof;
use App\Deprecated\Processes\Models\ReaderRevision;
use App\Deprecated\Processes\ReaderProofValidator;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Resolvers\Shell\ShellRequestResolver;
use App\Deprecated\Shell\ActiveRuleSet;
use App\Deprecated\Shell\Commands\ApproveProvenReader\ApproveProvenReaderCommand;
use App\Deprecated\Shell\Concerns\ResolvesProjectRules;
use App\Deprecated\Shell\Data\ReaderApproval;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\OwnerApproval;
use App\Deprecated\Shell\Exceptions\ReaderProofFailed;
use App\Deprecated\Shell\Exceptions\ReaderProposalRefused;
use App\Deprecated\Shell\Exceptions\RequestTransitionRefused;
use App\Deprecated\Shell\Jobs\ApproveProvenReader;
use App\Deprecated\Shell\Models\ClassificationRule;
use App\Deprecated\Shell\Models\RuleProposalRevision;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Shell\Commands\ProveReader\ProveReaderCommand;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Proves the request's draft reader against its sample runs, records the proof and moves the request on to the owner's
 * approval, or approves it by the proof when it only adds a reader; a failing check keeps the request awaiting proof
 * and names what failed.
 */
final readonly class ProveReaderHandler implements CommandHandler
{
    use ResolvesProjectRules;

    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('project')]
        private ShellRequestResolver $request,

        // ----------[ Dependencies ]----------

        private ReaderProofValidator $validator,
        private ShellRuleRegistry $startupRules,
        private ActiveRuleSet $activeRules,
        private AgentTextRenderer $texts,

    ) {}

    /**
     * @return Generator<int, ApproveProvenReader, mixed, ReaderProof>
     *
     * @throws ReaderProofFailed
     * @throws ReaderProposalRefused
     * @throws RequestTransitionRefused
     */
    public function handle(ProveReaderCommand $command): Generator
    {
        $request = $this->request->byId($command->requestId)->resolve();

        $reader = $request->getReaderRevision($command->readerRevisionId);
        $declaration = $this->declarationForProof($request, $reader);
        $samples = $this->samplesOf($request, $command->runIds);
        $branches = $this->validator->validate($reader->asResource(), $declaration->payload->contracts[0], $samples);
        $proof = $reader->createReaderProof($declaration, $branches, $command->actor());

        $request->prove();

        if ($this->isOnlyAddingAReader($declaration->payload)) {
            $approval = $this->approvalFor($request, $reader, $proof, $declaration->payload);

            yield new ApproveProvenReader($approval);
        }

        return $proof;
    }

    /**
     * Whether the rule lets run exactly what a rule in force already does, so all it adds is how its output is read.
     */
    private function isOnlyAddingAReader(ShellRule $rule): bool
    {
        return array_any(
            $this->projectRuleRegistry()->declaredRules(),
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
        $proposal = $request->ruleProposal->loadMissing('project');
        $classification = $proposal->project->classificationOf($rule);
        $inForce = $classification->map($this->activeRevisionOf(...))->getOrElse(0);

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

    /**
     * The declaration the reader proves, once the request awaits its proof.
     *
     * @throws ReaderProofFailed
     * @throws ReaderProposalRefused
     */
    private function declarationForProof(ShellRequest $request, ReaderRevision $reader): RuleProposalRevision
    {
        if (! $request->awaitsProof()) {
            throw ReaderProofFailed::notAwaiting($request->next_step->command);
        }

        $declarationRevision = $reader->declaration_revision;

        $noContract = ReaderProposalRefused::noContract($request->id, $declarationRevision);
        $declaration = $request->proposalRevisionReplying($declarationRevision)->getOrThrow($noContract);

        if ($this->hasNoReaderContracts($declaration)) {
            throw $noContract;
        }

        return $declaration;
    }

    private function activeRevisionOf(ClassificationRule $classification): int
    {
        return $classification->active_revision;
    }

    private function hasNoReaderContracts(RuleProposalRevision $declaration): bool
    {
        return $declaration->payload->contracts === [];
    }

    /**
     * Each run the ids name as a sample, refused already when it is no run of the request's actor.
     *
     * @param  string|list<string>  ...$runIds
     * @return list<ProofSample>
     */
    private function samplesOf(ShellRequest $request, array|string ...$runIds): array
    {
        $flatRunIds = IdList::flatten($runIds);

        $runs = ProcessRunResolver::collection($flatRunIds)->acrossActors()->acrossProjects()->ignoringMissing()->resolve()->keyBy('id');
        $samples = [];

        foreach ($flatRunIds as $runId) {
            $samples[] = ProofSample::ofRun($runId, $runs->get($runId), $request);
        }

        return $samples;
    }
}
