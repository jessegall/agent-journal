<?php

declare(strict_types=1);

namespace App\Shell\Commands\RecordShippedSample;

use App\Agents\Dtos\EvidenceRange;
use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Dtos\CapturedChunk;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\ProcessRun;
use App\Processes\OutputRecorder;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Commands\ApproveSample\ApproveSampleCommand;
use App\Shell\Commands\RecordEvidenceReads\RecordEvidenceReadsCommand;
use App\Shell\Commands\SettleSample\SettleSampleCommand;
use App\Shell\Commands\StartSample\StartSampleCommand;
use App\Shell\Enums\EvidenceSource;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Bind;
use Carbon\CarbonImmutable;
use Generator;

/**
 * Approves and starts the sample run, records the stored bytes as its one segment, records its envelope and its whole
 * stdout as read, and settles the request after it.
 */
#[Atomic]
final readonly class RecordShippedSampleHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private ShellRequestResolver $request,

        // ----------[ Dependencies ]----------

        private OutputRecorder $recorder,

    ) {}

    /**
     * @return Generator<int, ApproveSampleCommand|StartSampleCommand|RecordEvidenceReadsCommand|SettleSampleCommand, mixed, ProcessRun>
     */
    public function handle(RecordShippedSampleCommand $command): Generator
    {
        $request = $this->request->resolve();

        $id = $request->id;

        $permit = yield from Child::result(new ApproveSampleCommand($id, 1, $request->source_digest));

        $sampleKey = $this->sampleKey($command);

        $started = yield from Child::result(new StartSampleCommand($id, $permit->id, $sampleKey));

        $run = ProcessRunResolver::one($started->id)->resolve();

        yield $this->recordOutput($run, $command);
        yield new SettleSampleCommand($id);

        return $run;
    }

    private function sampleKey(RecordShippedSampleCommand $command): string
    {
        return "shipped-{$command->reader->tool}-{$command->sample->file}";
    }

    private function recordOutput(ProcessRun $run, RecordShippedSampleCommand $command): RecordEvidenceReadsCommand
    {
        $reader = $command->reader;
        $sample = $command->sample;
        $bytes = $reader->outputOf($sample);
        $segment = $run->createSegmentRun(new SegmentKey(1, 1, $reader->invocation));
        $segment->start('shipped');
        $this->recorder->append(new CapturedChunk($segment, OutputStream::Stdout, $bytes, CarbonImmutable::now()));
        $segment->finishProcess($sample->end());
        $segment->finishDraining();
        $this->recorder->finish($segment, $sample->end());

        $id = $segment->id;

        $whole = EvidenceRange::whole($id, EvidenceSource::of(OutputStream::Stdout), $bytes);

        $ranges = [
            EvidenceRange::message($id),
            $whole,
        ];

        return new RecordEvidenceReadsCommand($run->id, $ranges, $run->outcome_version);
    }
}
