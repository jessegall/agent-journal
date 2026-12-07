<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequest\Resolvers;

use App\Http\Pages\Data\RequestWindowData;
use App\Http\Pages\PageDataResolver;
use App\Processes\Data\ProvenBranch;
use App\Processes\Data\ReaderProofData;
use App\Processes\Data\RequestListItemData;
use App\Processes\Data\SampleData;
use App\Processes\Models\ReaderProof;
use App\Processes\Models\ReaderRevision;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Shell\Data\Pages\DeclarationData;
use App\Shell\Data\ProposalData;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellRule;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\ShellRequest;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @extends PageDataResolver<RequestWindowData>
 */
#[Scoped]
final class ShellRequestDetailResolver extends PageDataResolver
{
    private const int PROPOSALS = 20;

    private const int REVISIONS = 20;

    private const int SAMPLES = 20;

    private const int SEGMENTS = 50;

    private const int READERS = 20;

    private const int PROOFS = 10;

    public function __construct(private readonly ShellRequestIdResolver $requestId) {}

    protected function resolveValue(): RequestWindowData
    {
        $request = ShellRequest::query()
            ->whereKey($this->requestId->resolve())
            ->firstOr(fn () => throw new NotFoundHttpException());

        $proposals = RuleProposal::query()->ofShellRequest($request->id)->limit(self::PROPOSALS)->get();
        $latest = $this->latestRuleOf($proposals->first());
        $active = $this->activeRule($request, $latest);

        $href = route('processes.shell-request', ['request' => $request->id], false);

        return RequestWindowData::from([
            'request' => RequestListItemData::fromRequest(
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
    private function latestRuleOf(RuleProposal|null $proposal = null): ShellRule|null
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

    private function activeRule(ShellRequest $request, ShellRule|null $declared = null): ClassificationRule|null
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

    private function proposalOf(RuleProposal $proposal, ClassificationRule|null $active = null): ProposalData
    {
        $proposalResource = $proposal->asResource();

        $classes = $active === null ? ShellClassSet::none() : $active->active_classes;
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
        $segments = $this->segments($permit);

        return SampleData::fromPermit($permit, $segments);
    }

    /**
     * @return list<string>
     */
    private function segmentsOf(string $runId): array
    {
        $segments = SegmentRun::query()->ofProcessRun($runId)->limit(self::SEGMENTS)->get();

        $lines = $segments->map(
            fn (SegmentRun $segment) => "{$segment->operation}: {$segment->lifecycle->value}, end {$segment->end_type->value}"
                .($segment->end->hasStatus() ? " {$segment->end_code}" : '').", capture {$segment->capture_state->value}",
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
    private function unsampledOf(ShellRequest $request, ShellRule|null $declared = null): array
    {
        $statuses = [];
        $endCodes = SegmentRunResolver::sampledEndCodesFor($request)->resolve();

        foreach ($declared === null ? [] : $declared->contracts as $contract) {
            foreach ($contract->exits->branchesMissing($endCodes) as $branch) {
                $statuses[] = $branch->status;
            }
        }

        return $statuses;
    }

    /**
     * @return list<string>
     */
    private function segments(EvidencePermit $permit): array
    {
        if ($permit->process_run_id === null) {
            return [];
        }

        return $this->segmentsOf($permit->process_run_id);
    }
}
