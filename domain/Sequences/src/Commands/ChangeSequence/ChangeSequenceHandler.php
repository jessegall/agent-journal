<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\ChangeSequence;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Exceptions\SequenceChangedMeanwhile;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Resolvers\SequenceResolver;

final readonly class ChangeSequenceHandler extends SequenceCommandHandler
{
    /**
     * @param  SequenceResolver<mixed> & RecordResolver<Sequence>  $sequence
     */
    public function __construct(
        #[Locked]
        #[Scoped([new IdScope(new EntryValue('command.sequenceId'))])]
        private SequenceResolver&RecordResolver $sequence
    ) {}

    public function handle(ChangeSequenceCommand $command): void
    {
        $sequence = $this->sequence->resolve();

        if ($sequence->version !== $command->openedVersion) {
            throw SequenceChangedMeanwhile::since($command->openedVersion, $sequence->version);
        }

        $sequence->change($command->name, $sequence->summary, $command->steps);
    }
}
