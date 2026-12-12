<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\BusMessage;
use Generator;

/**
 * Runs one command: a public handle() method whose parameters the bus binds, and that only calls models.
 */
abstract readonly class CommandHandler
{
    /**
     * Steps whose commands run in this command's transaction, each answer sent back to the steps; a handler yields
     * them and gets back what they return, or else the last command's answer: $record = yield $this->atomic(self::stepsOf(...)).
     *
     * @param  Generator<int, BusMessage, mixed, mixed>  $steps
     * @return AtomicCommandBatch
     */
    protected function atomic(Generator $steps): AtomicCommandBatch
    {
        return new AtomicCommandBatch($steps);
    }
}
