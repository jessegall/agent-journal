<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\KeepGivenText;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\GivenTextState;
use App\Engine\States\StateStackHandler;
use Generator;

#[Handles(KeepGivenTextCommand::class)]
final readonly class KeepGivenTextHandler extends StateStackHandler
{
    /**
     * Pushes the mark onto the actor's stack, where the marks it already holds take it in.
     *
     * @param  KeepGivenTextCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    public function handle(KeepGivenTextCommand $command, Actor $actor): Generator
    {
        $marks = [$command->key => $command->mark];

        yield from $this->push(
            $actor,
            $this->builder->build(GivenTextState::class, ['marks' => $marks], $actor->actorId()),
        );
    }
}
