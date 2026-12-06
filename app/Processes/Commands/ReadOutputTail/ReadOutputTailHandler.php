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
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(ProcessRun::class, [
    new IdScope(new EntryValue('command.processRunId')),
])]

// ----------[ Class ]----------

final readonly class ReadOutputTailHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private StoredOutput $output,
        #[Resolver]
        private RunOutcomeResolver $runOutcomeResolver,
        #[Resolver]
        private SegmentRunResolver $segmentRunResolver,

    ) {}

    public function handle(ReadOutputTailCommand $command): OutputTail
    {
        $run = $this->run->resolve();
        $attempt = $this->segmentRunResolver->latestAttemptAt($run->id, $command->segment)->one()->resolve();
        $tail = $this->output->tail($attempt, $command->stream, $command->lines);

        $source = EvidenceSource::of($command->stream);

        $range = EvidenceRange::bytes(
            $attempt->id,
            $source,
            $tail['before'],
            $tail['end'],
        );

        EvidenceRead::createMany($run, $command->dispatchedBy(), [$range], $this->runOutcomeResolver->versionFor($run->id)->resolve());

        return new OutputTail(
            'diagnostic output',
            $command->stream->value,
            $tail['text'],
            $tail['before'],
            $tail['end'],
        );
    }
}
