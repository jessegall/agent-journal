<?php

declare(strict_types=1);

namespace App\Bus;

use App\Actors\ActorStore;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\JournalCommandDispatcher as JournalCommandsContract;
use App\Bus\Dtos\TrustedChild;
use App\Bus\Enums\CommandEntry;
use App\Bus\Exceptions\CommandDeclarationInvalid;
use App\Support\CommandRegistry;
use PhpOption\Option;

/**
 * Gives each trusted entry its own dispatcher; Core's transports and jobs ask for their entry's dispatcher by name, and
 * no payload or header can choose one.
 */
final readonly class JournalCommandDispatcher implements JournalCommandsContract
{
    public function __construct(
        private CommandBus $bus,
        private CommandRegistry $registry,
        private CommandEntrance $entrance,
        private ActorStore $actors,
    ) {}

    public function for(CommandEntry $entry): EntryDispatcher
    {
        return new EntryDispatcher($this->bus, $this->registry, $this->entrance, $entry);
    }

    /**
     * Runs trusted work under the handler's declared context.
     *
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     */
    public function run(Command $command): Option
    {
        $context = $this->registry->runContextOf($command::class)->getOrThrow(
            CommandDeclarationInvalid::for($command::class, 'it declares no reason the journal runs it for'),
        );

        return $this->runInContext($command, $context->entry, $context->reason);
    }

    /**
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     */
    public function runTrustedChild(Command $command, TrustedChild $trusted): Option
    {
        return $this->runInContext($command, $trusted->entry, $trusted->reason);
    }

    /**
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     */
    private function runInContext(Command $command, CommandEntry $entry, string $reason): Option
    {
        $dispatcher = $this->for($entry);

        return $this->actors->actAsSystem($reason, fn () => $dispatcher->run($command));
    }
}
