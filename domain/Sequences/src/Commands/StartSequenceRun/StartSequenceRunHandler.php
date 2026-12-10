<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\StartSequenceRun;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use Domain\Sequences\Commands\StartSequence\StartSequenceCommand;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Resolvers\SequenceResolver;
use Generator;

/**
 * @deprecated
 */
#[Atomic]
final readonly class StartSequenceRunHandler extends SequenceCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  SequenceResolver<Sequence>  $sequence
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private SequenceResolver $sequence,

    ) {}

    /** @return Generator<int, StartSequenceCommand, mixed, string> */
    public function handle(StartSequenceRunCommand $command): Generator
    {
        $sequence = $this->sequence->byId($command->sequenceId)->resolve();

        $run = $sequence->createSequenceRunForDefinition();
        $runId = $run->id;

        yield from $this->child(new StartSequenceCommand($runId, $command->sessionId));

        return $runId;
    }
}
