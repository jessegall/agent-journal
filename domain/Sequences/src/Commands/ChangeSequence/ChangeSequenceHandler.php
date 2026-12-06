<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\ChangeSequence;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Exceptions\SequenceChangedMeanwhile;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Resolvers\SequenceResolver;

// ----------[ Resolver Scopes ]----------

#[Scoped(Sequence::class, [
    new IdScope(new EntryValue('command.sequenceId')),
])]

// ----------[ Class ]----------

final readonly class ChangeSequenceHandler extends SequenceCommandHandler
{
    /**
     * @param  SequenceResolver<Sequence>  $sequence
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private SequenceResolver $sequence,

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
