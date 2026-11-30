<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests;

use App\Http\Pages\Requests\Show as RequestPageData;
use App\Web\Creation\SurfaceContext;

use App\Data\Pages\RequestWindowData;
use App\Http\Requests\Processes\RequestPageRequest;
use App\Models\CommandRules\ClassificationRule;
use App\Models\CommandRules\CommandRequest;
use App\Models\CommandRules\EvidencePermit;
use App\Models\CommandRules\RuleProposal;
use App\Models\CommandRules\RuleProposalRevision;
use App\Models\Runs\PartRun;
use App\Models\Runs\ReaderProof;
use App\Models\Runs\ReaderRevision;
use App\Processes\Data\ReaderProofData;
use App\Processes\Data\RequestRowData;
use App\Processes\Data\SampleData;
use App\Processes\Values\ProvenBranch;
use App\Profiles\Data\Pages\DeclarationData;
use App\Profiles\Data\ProposalData;
use App\Reads\PageFormRequests;
use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Native\LayoutNativeData;
use App\Http\Components\Layout\LayoutPartData;
use App\Values\CommandClassSet;
use App\Values\CommandRule;
use App\Web\Creation\Contracts\ContextPageBuilder;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * One command request of the current project with everything an approval binds; a request of another project is not
 * found.
 */
final readonly class ShowBuilder implements ContextPageBuilder
{
    public function __construct(private PageFormRequests $requests) {}

    public function build(SurfaceContext $context): RequestPageData
    {
        $visit = $context->visit();

        return RequestPageData::build()->shown($this->content($visit))->finish();
    }

    private function content(Request $visit): DeclaredLayoutData
    {
        $input = $this->requests->forVisit(RequestPageRequest::class, $visit);

        $request = CommandRequest::query()
            ->whereKey($input->requestId())
            ->firstOr(fn () => throw new NotFoundHttpException());

        $proposals = RuleProposal::query()->ofCommandRequest($request->id)->limit(20)->get();
        $latest = null;
        $latestProposal = $proposals->first();

        if ($latestProposal !== null) {
            $latestRevision = $latestProposal->revisions()->newestRevisionFirst()->first();
            $latest = $latestRevision?->payload;
        }

        $active = $this->activeRule($request, $latest);

        $detail = RequestWindowData::from([
            'request' => RequestRowData::fromRequest(
                $request,
                route('processes.command-request', ['request' => $request->id], absolute: false),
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

        return DeclaredLayoutData::build()
            ->root(
                LayoutPartData::build()
                    ->asBox()
                    ->key('request')
                    ->style('stack')
                    ->children(
                        LayoutPartData::build()
                            ->asBox()
                            ->key('header')
                            ->style('header')
                            ->children(
                                LayoutPartData::build()
                                    ->asText()
                                    ->key('title')
                                    ->value("Request: {$request->operation}")
                                    ->style('heading')
                                    ->finish(),
                            )
                            ->finish(),
                        LayoutPartData::build()
                            ->asNative()
                            ->key('detail')
                            ->native(
                                LayoutNativeData::build()->component('processes/RequestWindow')->props($detail)->finish(),
                            )
                            ->finish(),
                    )
                    ->finish(),
            )
            ->finish();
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
        $revisions = $proposal->revisions()->newestRevisionFirst()->limit(20)->get();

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
        $permits = EvidencePermit::query()->ofCommandRequest($request->id)->limit(20)->get();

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
        return array_values(PartRun::query()->ofProcessRun($runId)->limit(50)->get()->map(
            fn (PartRun $part) => "{$part->operation}: {$part->lifecycle->value}, end {$part->end_type->value}"
                .($part->end->hasStatus() ? " {$part->end_code}" : '').", capture {$part->capture_state->value}",
        )->all());
    }

    /**
     * @return list<ReaderProofData>
     */
    private function readersOf(CommandRequest $request): array
    {
        $readers = ReaderRevision::query()->ofCommandRequest($request->id)->limit(20)->get();

        return array_values($readers->map(fn (ReaderRevision $reader) => new ReaderProofData(
            $reader->id,
            $reader->declaration_revision,
            array_values(ReaderProof::query()->ofReaderRevision($reader->id)->limit(10)->get()->map(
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
        $contracts = $declared === null ? [] : $declared->contracts;
        $statuses = [];

        foreach ($contracts as $contract) {
            foreach ($request->unsampledBranches($contract->exits) as $branch) {
                $statuses[] = $branch->status;
            }
        }

        return $statuses;
    }
}
