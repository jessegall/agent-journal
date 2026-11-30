<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Http\Pages\ProcessRuns\Show as RunPageData;
use App\Web\Creation\SurfaceContext;

use App\Http\Pages\ProcessRuns\ProcessRunsShow;
use App\Http\Requests\Processes\RunPageRequest;
use App\Models\Runs\OutputAssessment;
use App\Models\Runs\PartRun;
use App\Models\Runs\ProcessRun;
use App\Processes\Data\PartOutputData;
use App\Processes\Data\ProblemData;
use App\Processes\Data\RunWindowData;
use App\Processes\Resolvers\Support\RunSnapshotReader;
use App\Processes\StoredOutput;
use App\Reads\PageFormRequests;
use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Contracts\ContextPageBuilder;
use Illuminate\Http\Request;

/**
 * One run of the current project for its page: the live snapshot, the escaped tail of every stream of every part and
 * the problems of each part's latest assessment, or the removed page when the viewer cannot see the run.
 */
final readonly class ShowBuilder implements ContextPageBuilder
{
    private const int TAIL_LINES = 200;

    public function __construct(
        private PageFormRequests $requests,
        private RunSnapshotReader $snapshots,
        private StoredOutput $output,
        private ProcessRunsShow $layout,
    ) {}

    public function build(SurfaceContext $context): RunPageData
    {
        $visit = $context->visit();

        return RunPageData::build()->shown($this->content($visit))->finish();
    }

    private function content(Request $visit): DeclaredLayoutData
    {
        $input = $this->requests->forVisit(RunPageRequest::class, $visit);

        if (! $this->snapshots->canSee($input->runId())) {
            return $this->layout->removed();
        }

        $snapshot = $this->snapshots->snapshot($input->runId());
        $run = ProcessRun::query()->forActor()->whereKey($snapshot->runId)->firstOrFail();
        $parts = $run->parts()->limit(ProcessRun::PART_LIMIT)->get();

        $detail = new RunWindowData(
            $snapshot,
            $parts->mapWithKeys(fn (PartRun $part) => [$part->id => $this->outputsOf($part)])->all(),
            $parts->mapWithKeys(fn (PartRun $part) => [$part->id => $this->problemsOf($part)])->all(),
            $run->stop_reason,
        );

        return $this->layout->of($detail);
    }

    /**
     * @return list<PartOutputData>
     */
    private function outputsOf(PartRun $part): array
    {
        $outputs = [];

        foreach ($part->recordedStreams() as $stream) {
            $tail = $this->output->tail($part, $stream, self::TAIL_LINES);
            $outputs[] = new PartOutputData($stream->value, $tail['before'], $tail['end'], $tail['text']);
        }

        return $outputs;
    }

    /**
     * @return list<ProblemData>
     */
    private function problemsOf(PartRun $part): array
    {
        $result = OutputAssessment::findLatestOf($part);

        if ($result === null) {
            return [];
        }

        return array_map(ProblemData::fromProblem(...), $result->problems->items());
    }
}
