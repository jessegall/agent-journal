<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadOutputTail;

use App\Agents\Dtos\EvidenceRange;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Data\OutputTail;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\StoredOutput;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Shell\Enums\EvidenceSource;
use App\Shell\Models\EvidenceRead;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(SegmentRun::class, new PredicateScope('latestAttemptAt', new Bind('processRunId'), new Bind('segment')))]

final readonly class ReadOutputTailHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     * @param  SegmentRunResolver<SegmentRun>  $segment
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId')]
        private ProcessRunResolver $run,

        private SegmentRunResolver $segment,

        // ----------[ Dependencies ]----------

        private StoredOutput $output,

    ) {}

    public function handle(ReadOutputTailCommand $command): OutputTail
    {
        $run = $this->run->resolve();
        $attempt = $this->segment->resolve();
        $stream = $command->stream;

        $tail = $this->output->tail($attempt, $stream, $command->lines);

        $source = EvidenceSource::of($stream);

        $range = EvidenceRange::bytes(
            $attempt->id,
            $source,
            $tail['before'],
            $tail['end'],
        );

        EvidenceRead::createMany($run, $command->actor(), [$range], $run->outcome_version);

        return new OutputTail(
            'diagnostic output',
            $stream->value,
            $tail['text'],
            $tail['before'],
            $tail['end'],
        );
    }
}
