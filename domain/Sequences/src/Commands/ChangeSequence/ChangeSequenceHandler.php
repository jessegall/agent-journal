<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\ChangeSequence;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Exceptions\SequenceChangedMeanwhile;
use Domain\Sequences\Resolvers\SequenceResolver;

final readonly class ChangeSequenceHandler extends SequenceCommandHandler
{
    public function __construct(#[Resolver(lock: true)]
        private SequenceResolver $sequenceResolver) {}

    public function handle(ChangeSequenceCommand $command): void
    {
        $sequence = $this->sequenceResolver->oneById($command->sequenceId)->resolve();

        if ($sequence->version !== $command->openedVersion) {
            throw SequenceChangedMeanwhile::since($command->openedVersion, $sequence->version);
        }

        $sequence->change($command->name, $sequence->summary, $command->steps);
    }
}
