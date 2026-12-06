<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadOutputTail;

use App\Agents\Dtos\EvidenceRange;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Data\OutputTail;
use App\Processes\Models\ProcessRun;
use App\Processes\StoredOutput;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Processes\RunOutcomeResolver;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Shell\Enums\EvidenceSource;
use App\Shell\Models\EvidenceRead;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;

final readonly class ReadOutputTailHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private ProcessRunResolver $run,

        #[Resolver]
        private RunOutcomeResolver $outcome,

        #[Resolver]
        private SegmentRunResolver $segment,

        // ----------[ Dependencies ]----------

        private StoredOutput $output,

    ) {}

    public function handle(ReadOutputTailCommand $command): OutputTail
    {
        $run = $this->run->resolve();
        $attempt = $this->segment->latestAttemptAt($run->id, $command->segment)->one()->resolve();
        $tail = $this->output->tail($attempt, $command->stream, $command->lines);

        $source = EvidenceSource::of($command->stream);

        $range = EvidenceRange::bytes(
            $attempt->id,
            $source,
            $tail['before'],
            $tail['end'],
        );

        EvidenceRead::createMany($run, $command->dispatchedBy(), [$range], $this->outcome->versionFor($run->id)->resolve());

        return new OutputTail(
            'diagnostic output',
            $command->stream->value,
            $tail['text'],
            $tail['before'],
            $tail['end'],
        );
    }
}
