<?php

declare(strict_types=1);

namespace App\Http\View\Processes;

use App\CommandRules\Data\CommandClassSet;
use App\CommandRules\Data\CommandRule;
use App\CommandRules\Models\ClassificationRule;
use App\CommandRules\Models\CommandRequest;
use App\CommandRules\Models\EvidencePermit;
use App\CommandRules\Models\RuleProposal;
use App\CommandRules\Models\RuleProposalRevision;
use App\Http\Pages\Data\RequestWindowData;
use App\Processes\Data\ProvenBranch;
use App\Processes\Data\ReaderProofData;
use App\Processes\Data\RequestRowData;
use App\Processes\Data\SampleData;
use App\Processes\Models\PartRun;
use App\Processes\Models\ReaderProof;
use App\Processes\Models\ReaderRevision;
use App\Profiles\Data\Pages\DeclarationData;
use App\Profiles\Data\ProposalData;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * One command request: its next steps, the rule proposals for it with their revisions, its evidence samples, the
 * readers proven for it, the exit statuses no sample covers yet, and the rule in force. A request that is not there is
 * not found.
 */
#[TypeScript]
final class CommandRequestPage extends Data
{
    private const int PROPOSALS = 20;

    private const int REVISIONS = 20;

    private const int SAMPLES = 20;

    private const int PARTS = 50;

    private const int READERS = 20;

    private const int PROOFS = 10;

    public readonly Lazy|RequestWindowData $detail;

    public function __construct(
        // ----------[ Input ]----------

        public readonly string $requestId,
    ) {
        $this->detail = Lazy::closure(fn () => $this->resolveDetail());
    }

    // ----------[ Resolvers ]----------

    private function resolveDetail(): RequestWindowData
    {
        $request = CommandRequest::query()
            ->whereKey($this->requestId)
            ->firstOr(fn () => throw new NotFoundHttpException());

        $proposals = RuleProposal::query()->ofCommandRequest($request->id)->limit(self::PROPOSALS)->get();
        $latest = $this->latestRuleOf($proposals->first());
        $active = $this->activeRule($request, $latest);

        return RequestWindowData::from([
            'request' => RequestRowData::fromRequest(
                $request,
                route('processes.command-request', ['request' => $request->id], false),
            ),
            'steps' => $request->nextStep->steps,
            'proposals' => array_values(
                $proposals->map(fn (RuleProposal $proposal) => $this->proposalOf($proposal, $active))->all(),
            ),
            'samples' => $this->samplesOf($request),
            'readers' => $this->readersOf($request),
            'unsampledStatuses' => $this->unsampledOf($request, $latest),
            'activeRuleId' => $active?->id,
            'activeRevision' => $active === null ? 0 : $active->active_revision,
            'lineDigest' => $request->source_digest,
        ]);
    }

    // ----------[ Internals ]----------

    /**
     * The rule the newest revision of the newest proposal declares, or none while there is no proposal or revision.
     */
    private function latestRuleOf(RuleProposal|null $proposal): CommandRule|null
    {
        if ($proposal === null) {
            return null;
        }

        $revision = $proposal->revisions()->newestRevisionFirst()->first();

        if ($revision === null) {
            return null;
        }

        return $revision->payload;
    }

    private function activeRule(CommandRequest $request, CommandRule|null $declared): ClassificationRule|null
    {
        if ($declared === null) {
            return null;
        }

        return ClassificationRule::query()
            ->inProject($request->project_id)
            ->ofRule($declared->scope, $declared->id)
            ->withActiveRevision()
            ->first();
    }

    private function proposalOf(RuleProposal $proposal, ClassificationRule|null $active): ProposalData
    {
        $classes = $active === null ? CommandClassSet::none() : $active->activeRevision->payload->classes;
        $revisions = $proposal->revisions()->newestRevisionFirst()->limit(self::REVISIONS)->get();

        return ProposalData::from([
            'id' => $proposal->id,
            'state' => $proposal->status->value,
            'currentRevision' => $proposal->current_revision,
            'author' => "{$proposal->author_type}:{$proposal->author_id}",
            'revisions' => array_values($revisions->map(
                fn (RuleProposalRevision $revision) => DeclarationData::fromRevision($revision, $classes),
            )->all()),
        ]);
    }

    /**
     * @return list<SampleData>
     */
    private function samplesOf(CommandRequest $request): array
    {
        $permits = EvidencePermit::query()->ofCommandRequest($request->id)->limit(self::SAMPLES)->get();

        return array_values($permits->map(fn (EvidencePermit $permit) => SampleData::fromPermit(
            $permit,
            $permit->process_run_id === null ? [] : $this->partsOf($permit->process_run_id),
        ))->all());
    }

    /**
     * @return list<string>
     */
    private function partsOf(string $runId): array
    {
        return array_values(PartRun::query()->ofProcessRun($runId)->limit(self::PARTS)->get()->map(
            fn (PartRun $part) => "{$part->operation}: {$part->lifecycle->value}, end {$part->end_type->value}"
                .($part->end->hasStatus() ? " {$part->end_code}" : '').", capture {$part->capture_state->value}",
        )->all());
    }

    /**
     * @return list<ReaderProofData>
     */
    private function readersOf(CommandRequest $request): array
    {
        $readers = ReaderRevision::query()->ofCommandRequest($request->id)->limit(self::READERS)->get();

        return array_values($readers->map(fn (ReaderRevision $reader) => new ReaderProofData(
            $reader->id,
            $reader->declaration_revision,
            array_values(ReaderProof::query()->ofReaderRevision($reader->id)->limit(self::PROOFS)->get()->map(
                fn (ReaderProof $proof) => "{$proof->id}: ".implode(', ', array_map(
                    fn (ProvenBranch $branch) => "exit {$branch->status} {$branch->outcome->value}",
                    $proof->proven_branches->items(),
                )),
            )->all()),
        ))->all());
    }

    /**
     * @return list<int>
     */
    private function unsampledOf(CommandRequest $request, CommandRule|null $declared): array
    {
        $statuses = [];

        foreach ($declared === null ? [] : $declared->contracts as $contract) {
            foreach ($request->unsampledBranches($contract->exits) as $branch) {
                $statuses[] = $branch->status;
            }
        }

        return $statuses;
    }
}
