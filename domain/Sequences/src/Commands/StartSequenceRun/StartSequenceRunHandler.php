<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\StartSequenceRun;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Sequences\Commands\StartSequence\StartSequenceCommand;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceResolver;
use Generator;

// ----------[ Resolver Scopes ]----------

#[Scoped(Sequence::class, [
    new IdScope(new EntryValue('command.sequenceId')),
])]

// ----------[ Class ]----------

#[AtomicChildren('A sequence run is recorded only when it starts.')]
final readonly class StartSequenceRunHandler extends SequenceCommandHandler
{
    /**
     * @param  SequenceResolver<Sequence>  $sequence
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private SequenceResolver $sequence,

    ) {}

    /** @return Generator<int, StartSequenceCommand, mixed, string> */
    public function handle(StartSequenceRunCommand $command): Generator
    {
        $sequence = $this->sequence->resolve();
        $run = SequenceRun::createForDefinition($sequence);

        yield from Child::run(new StartSequenceCommand($run->id, $command->sessionId));

        return $run->id;
    }
}
