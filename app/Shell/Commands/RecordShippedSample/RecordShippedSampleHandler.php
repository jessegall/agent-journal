<?php

declare(strict_types=1);

namespace App\Shell\Commands\RecordShippedSample;

use App\Agents\Dtos\EvidenceRange;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\MarkSegmentRunCapture\MarkSegmentRunCaptureCommand;
use App\Processes\Concerns\AppendsOutput;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;
use App\Processes\ManifestValidator;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\OutputRecorder;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Commands\ApproveSample\ApproveSampleCommand;
use App\Shell\Commands\RecordEvidenceViews\RecordEvidenceViewsCommand;
use App\Shell\Commands\SettleSample\SettleSampleCommand;
use App\Shell\Commands\StartSample\StartSampleCommand;
use App\Shell\Enums\EvidenceSource;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Bind;
use Generator;

/**
 * Approves and starts the sample run, records the stored bytes as its one segment, records its envelope and its whole
 * stdout as read, and settles the request after it.
 */
#[Atomic]
final readonly class RecordShippedSampleHandler implements CommandHandler
{
    use AppendsOutput;
    use InteractsWithBus;

    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private ShellRequestResolver $request,

        // ----------[ Dependencies ]----------

        private OutputRecorder $recorder,
        private ManifestValidator $manifests,

    ) {}

    /**
     * @return Generator<int, ApproveSampleCommand|StartSampleCommand|MarkSegmentRunCaptureCommand|RecordEvidenceViewsCommand|SettleSampleCommand, mixed, ProcessRun>
     */
    public function handle(RecordShippedSampleCommand $command): Generator
    {
        $request = $this->request->resolve();

        $requestId = $request->id;

        $permit = yield from $this->childResult(new ApproveSampleCommand($requestId, 1, $request->source_digest));

        $sampleKey = $this->sampleKey($command);

        $started = yield from $this->childResult(new StartSampleCommand($requestId, $permit->id, $sampleKey));

        $run = ProcessRunResolver::one($started->id)->resolve();

        $bytes = $command->reader->outputOf($command->sample);

        $segment = $this->recordSegment($run, $command, $bytes);
        $ranges = $this->readRanges($segment, $bytes);
        $resource = $segment->load('chunks')->asResource();
        $capture = $this->manifests->stateOf($resource, $resource->chunks);

        yield new MarkSegmentRunCaptureCommand($run->id, $segment->id, $capture);
        yield new RecordEvidenceViewsCommand($run->id, $ranges, $run->outcome_version);
        yield new SettleSampleCommand($requestId);

        return $run;
    }

    private function sampleKey(RecordShippedSampleCommand $command): string
    {
        return "shipped-{$command->reader->tool}-{$command->sample->file}";
    }

    private function recordSegment(
        ProcessRun $run,
        RecordShippedSampleCommand $command,
        string $bytes,
    ): SegmentRun {
        $sample = $command->sample;
        $segment = $run->createSegmentRun(new SegmentKey(1, 1, $command->reader->invocation));
        $segment->start('shipped');
        $this->appendOutput($segment, OutputStream::Stdout, $bytes);
        $segment->finishProcess($sample->end());
        $segment->finishDraining();

        return $segment;
    }

    /** @return list<EvidenceRange> */
    private function readRanges(SegmentRun $segment, string $bytes): array
    {
        $segmentId = $segment->id;
        $source = EvidenceSource::of(OutputStream::Stdout);

        return [
            EvidenceRange::message($segmentId),
            EvidenceRange::whole($segmentId, $source, $bytes),
        ];
    }
}
