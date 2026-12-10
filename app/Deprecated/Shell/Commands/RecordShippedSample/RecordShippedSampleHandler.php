<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\RecordShippedSample;

use App\Agents\Dtos\EvidenceRange;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\FinishSegmentRun\FinishSegmentRunCommand;
use App\Deprecated\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Deprecated\Processes\Commands\StartSegmentRun\StartSegmentRunCommand;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Resolvers\Shell\ShellRequestResolver;
use App\Deprecated\Shell\Commands\ApproveSample\ApproveSampleCommand;
use App\Deprecated\Shell\Commands\RecordEvidenceViews\RecordEvidenceViewsCommand;
use App\Deprecated\Shell\Commands\SettleSample\SettleSampleCommand;
use App\Deprecated\Shell\Commands\StartSample\StartSampleCommand;
use App\Deprecated\Shell\Enums\EvidenceSource;
use App\Deprecated\Shell\Models\ShellRequest;
use Generator;
use App\Deprecated\Shell\Commands\RecordShippedSample\RecordShippedSampleCommand;

/**
 * Approves and starts the sample run, records the stored bytes as its one segment, records its envelope and its whole
 * stdout as read, and settles the request after it.
 *
 * @deprecated
 */
#[Atomic]
final readonly class RecordShippedSampleHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * The host a shipped sample's segment ran on: none, its bytes were shipped with the journal.
     */
    private const string HOST = 'shipped';

    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ShellRequestResolver $request,

    ) {}

    /**
     * @return Generator<int, ApproveSampleCommand|StartSampleCommand|StartSegmentRunCommand|RecordRunChunkCommand|FinishSegmentRunCommand|RecordEvidenceViewsCommand|SettleSampleCommand, mixed, ProcessRun>
     */
    public function handle(RecordShippedSampleCommand $command): Generator
    {
        $request = $this->request->byId($command->requestId)->resolve();

        $requestId = $request->id;

        $permit = yield from $this->childResult(new ApproveSampleCommand($requestId, 1, $request->source_digest));

        $sampleKey = $this->sampleKey($command);

        $started = yield from $this->childResult(new StartSampleCommand($requestId, $permit->id, $sampleKey));

        $run = ProcessRunResolver::one($started->id)->resolve();

        $bytes = $command->reader->outputOf($command->sample);

        $key = new SegmentKey(1, 1, $command->reader->invocation);
        $segment = $run->createSegmentRun($key);
        $ranges = $this->readRanges($segment, $bytes);
        $output = new RecordRunChunkCommand($run->id, OutputStream::Stdout, 1, 1, $key->operation, 0, base64_encode($bytes));

        yield new StartSegmentRunCommand($run->id, $segment->id, self::HOST);
        yield $output;
        yield new FinishSegmentRunCommand(
            $run->id,
            $segment->id,
            $command->sample->end(),
            true,
        );
        yield new RecordEvidenceViewsCommand($run->id, $ranges, $run->outcome_version);
        yield new SettleSampleCommand($requestId);

        return $run;
    }

    private function sampleKey(RecordShippedSampleCommand $command): string
    {
        return "shipped-{$command->reader->tool}-{$command->sample->file}";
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
