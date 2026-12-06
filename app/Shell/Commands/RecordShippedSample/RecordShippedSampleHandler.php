<?php

declare(strict_types=1);

namespace App\Shell\Commands\RecordShippedSample;

use App\Agents\Dtos\EvidenceRange;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Dtos\CapturedChunk;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\SegmentRun;
use App\Processes\OutputRecorder;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Processes\RunOutcomeResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Commands\ApproveSample\ApproveSampleCommand;
use App\Shell\Commands\RecordEvidenceReads\RecordEvidenceReadsCommand;
use App\Shell\Commands\SettleSample\SettleSampleCommand;
use App\Shell\Commands\StartSample\StartSampleCommand;
use App\Shell\Enums\EvidenceSource;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Carbon\CarbonImmutable;
use Generator;

/**
 * Approves and starts the sample run, records the stored bytes as its one segment, records its envelope and its whole
 * stdout as read, and settles the request after it.
 */
// ----------[ Resolver Scopes ]----------

#[Scoped(ShellRequest::class, [
    new IdScope(new EntryValue('command.requestId')),
])]

// ----------[ Attributes ]----------

#[AtomicChildren('A shipped sample is recorded, read and settled together.')]
final readonly class RecordShippedSampleHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private ShellRequestResolver $request,

        // ----------[ Dependencies ]----------

        private OutputRecorder $recorder,
        #[Resolver]
        private ProcessRunResolver $processRunResolver,
        #[Resolver]
        private RunOutcomeResolver $runOutcomeResolver,

    ) {}

    /**
     * @return Generator<int, ApproveSampleCommand|StartSampleCommand|RecordEvidenceReadsCommand|SettleSampleCommand, mixed, string>
     */
    public function handle(RecordShippedSampleCommand $command): Generator
    {
        $reader = $command->reader;
        $sample = $command->sample;
        $request = $this->request->resolve();
        $permit = (yield from Child::run(new ApproveSampleCommand($request->id, 1, $request->source_digest)))->get();
        $runId = (yield from Child::run(new StartSampleCommand($request->id, $permit, "shipped-{$reader->tool}-{$sample->file}")))->get();

        yield $this->recordOutput($runId, $command);

        yield new SettleSampleCommand($request->id);

        return $runId;
    }

    private function recordOutput(string $runId, RecordShippedSampleCommand $command): RecordEvidenceReadsCommand
    {
        $reader = $command->reader;
        $sample = $command->sample;
        $run = $this->processRunResolver->forAnyoneWithId($runId)->one()->resolve();
        $bytes = $reader->outputOf($sample);
        $segment = SegmentRun::create($run, new SegmentKey(1, 1, $reader->invocation));
        $segment->start('shipped');
        $this->recorder->append(new CapturedChunk($segment, OutputStream::Stdout, $bytes, CarbonImmutable::now()));
        $segment->finishProcess($sample->end());
        $segment->finishDraining();
        $this->recorder->finish($segment, $sample->end());

        $whole = EvidenceRange::whole($segment->id, EvidenceSource::of(OutputStream::Stdout), $bytes);

        $ranges = [
            EvidenceRange::message($segment->id),
            $whole,
        ];

        return new RecordEvidenceReadsCommand($run->id, $ranges, $this->runOutcomeResolver->versionFor($run->id)->resolve());
    }
}
