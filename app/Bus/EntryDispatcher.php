<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\Enums\CommandEntry;
use App\Bus\Exceptions\CommandNotRegistered;
use App\Support\CommandRegistry;
use PhpOption\Option;

/**
 * The dispatcher of one entry: it runs only that entry's commands, through the shared bus, and answers any other
 * command as the bus answers an unknown one, so an entry never shows what another entry may run.
 */
final readonly class EntryDispatcher
{
    public function __construct(
        private CommandBus $bus,
        private CommandRegistry $registry,
        private CommandEntrance $entrance,
        private CommandEntry $entry,
    ) {}

    /**
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     *
     * @throws CommandNotRegistered
     */
    public function run(Command $command): Option
    {
        if ($this->hasWrongEntry($command)) {
            throw CommandNotRegistered::for($command::class);
        }

        return $this->entrance->through($this->entry, fn () => $this->bus->run($command));
    }

    /** @param  \App\Bus\Contracts\Command<*>  $command */
    private function hasWrongEntry(\App\Bus\Contracts\Command $command): bool
    {
        return ! $this->registry->has($command::class) || $this->registry->entryOf($command::class) !== $this->entry;
    }
}
