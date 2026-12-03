<?php

declare(strict_types=1);

namespace App\Http\View\Processes;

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
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellRule;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\ShellRequest;
use Spatie\LaravelData\Attributes\Validation\Ulid;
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
final class ShellRequestPage extends Data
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

        #[Ulid]
        public readonly string $requestId,
    ) {
        $this->detail = Lazy::closure(fn () => $this->resolveDetail());
    }

    // ----------[ Resolvers ]----------

    private function resolveDetail(): RequestWindowData
    {
        $request = ShellRequest::query()
            ->whereKey($this->requestId)
            ->firstOr(fn () => throw new NotFoundHttpException());

        $proposals = RuleProposal::query()->ofShellRequest($request->id)->limit(self::PROPOSALS)->get();
        $latest = $this->latestRuleOf($proposals->first());
        $active = $this->activeRule($request, $latest);

        $href = route('processes.shell-request', ['request' => $request->id], false);

        return RequestWindowData::from([
            'request' => RequestRowData::fromRequest(
                $request,
                $href,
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
    private function latestRuleOf(RuleProposal|null $proposal): ShellRule|null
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

    private function activeRule(ShellRequest $request, ShellRule|null $declared): ClassificationRule|null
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
        $proposalResource = $proposal->asResource();

        $classes = $active === null ? ShellClassSet::none() : $active->activeRevision->payload->classes;
        $revisions = $proposal->revisions()->newestRevisionFirst()->limit(self::REVISIONS)->get();

        $declarations = $revisions->map(
            fn (RuleProposalRevision $revision) => DeclarationData::fromRevision($revision, $classes),
        );

        return ProposalData::from([
            'id' => $proposalResource->id,
            'state' => $proposalResource->status->value,
            'currentRevision' => $proposalResource->currentRevision,
            'author' => "{$proposalResource->authorType}:{$proposalResource->authorId}",
            'revisions' => array_values($declarations->all()),
        ]);
    }

    /**
     * @return list<SampleData>
     */
    private function samplesOf(ShellRequest $request): array
    {
        $permits = EvidencePermit::query()->ofShellRequest($request->id)->limit(self::SAMPLES)->get();

        $samples = $permits->map(fn (EvidencePermit $permit) => $this->sampleOf($permit));

        return array_values($samples->all());
    }

    private function sampleOf(EvidencePermit $permit): SampleData
    {
        $parts = $this->parts($permit);

        return SampleData::fromPermit($permit, $parts);
    }

    /**
     * @return list<string>
     */
    private function partsOf(string $runId): array
    {
        $parts = PartRun::query()->ofProcessRun($runId)->limit(self::PARTS)->get();

        $lines = $parts->map(
            fn (PartRun $part) => "{$part->operation}: {$part->lifecycle->value}, end {$part->end_type->value}"
                .($part->end->hasStatus() ? " {$part->end_code}" : '').", capture {$part->capture_state->value}",
        );

        return array_values($lines->all());
    }

    /**
     * @return list<ReaderProofData>
     */
    private function readersOf(ShellRequest $request): array
    {
        $readers = ReaderRevision::query()->ofShellRequest($request->id)->limit(self::READERS)->get();

        $readerProofs = $readers->map(fn (ReaderRevision $reader) => self::readerProofOf($reader));

        return array_values($readerProofs->all());
    }

    private static function readerProofOf(ReaderRevision $reader): ReaderProofData
    {
        $readerResource = $reader->asResource();

        $proofs = ReaderProof::query()->ofReaderRevision($reader->id)->limit(self::PROOFS)->get();
        $proofLines = $proofs->map(fn (ReaderProof $proof) => self::proofLineOf($proof));
        $lines = array_values($proofLines->all());

        return new ReaderProofData($readerResource->id, $readerResource->declarationRevision, $lines);
    }

    private static function proofLineOf(ReaderProof $proof): string
    {
        $branches = array_map(
            fn (ProvenBranch $branch) => "exit {$branch->status} {$branch->outcome->value}",
            $proof->proven_branches->items(),
        );

        return "{$proof->id}: ".implode(', ', $branches);
    }

    /**
     * @return list<int>
     */
    private function unsampledOf(ShellRequest $request, ShellRule|null $declared): array
    {
        $statuses = [];

        foreach ($declared === null ? [] : $declared->contracts as $contract) {
            foreach ($request->unsampledBranches($contract->exits) as $branch) {
                $statuses[] = $branch->status;
            }
        }

        return $statuses;
    }

    /**
     * @return list<string>
     */
    private function parts(EvidencePermit $permit): array
    {
        if ($permit->process_run_id === null) {
            return [];
        }

        return $this->partsOf($permit->process_run_id);
    }
    public function title(): string
    {
        return "Request {$this->requestId}";
    }
}
