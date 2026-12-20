<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Exceptions\CommandNameTaken;
use App\Engine\Bus\Exceptions\HandlerMissing;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;

/**
 * Which handler runs which command, read from the #[Handles] of the handler beside each command the journal lists.
 */
final class HandlerRegistry
{
    /**
     * @var array<class-string<Command>, class-string<CommandHandler>>
     */
    private array $handlers;

    /**
     * @var array<string, class-string<Command>>
     */
    private array $commandsByName;

    public function __construct(private readonly Journal $journal) {}

    /**
     * The handler class of a command.
     *
     * @param  class-string<Command>  $command
     * @return class-string<CommandHandler>
     */
    public function handlerOf(string $command): string
    {
        return $this->all()[$command] ?? throw HandlerMissing::for($command);
    }

    /**
     * The command a registered handler handles, by the command's short class name; none for a name no handler handles.
     *
     * @param  string  $name
     * @return Option<class-string<Command>>
     */
    public function commandNamed(string $name): Option
    {
        return Option::fromArraysValue($this->commandsByName ??= $this->byName(), $name);
    }

    /**
     * Every handler by the command it handles, found once.
     *
     * @return array<class-string<Command>, class-string<CommandHandler>>
     */
    private function all(): array
    {
        return $this->handlers ??= $this->handlersByCommand();
    }

    /**
     * The handler beside every command of the engine and of the domains that run, by the command.
     *
     * @return array<class-string<Command>, class-string<CommandHandler>>
     */
    private function handlersByCommand(): array
    {
        $handlers = [];

        foreach ($this->journal->commands()->names() as $command) {
            $handlers[$command] = self::handlerBeside($command);
        }

        return $handlers;
    }

    /**
     * The handler beside a command: <Verb><Model>Handler in the command's own namespace, which must handle it.
     *
     * @param  class-string<Command>  $command
     * @return class-string<CommandHandler>
     */
    private static function handlerBeside(string $command): string
    {
        $handler = substr($command, 0, -strlen('Command')).'Handler';

        if (! self::isHandlerOf($handler, $command)) {
            throw HandlerMissing::for($command);
        }

        return $handler;
    }

    /**
     * Whether the class is a command handler marked as handling the command.
     *
     * @param  string  $handler
     * @param  string  $command
     *
     * @phpstan-assert-if-true class-string<CommandHandler> $handler
     *
     * @return bool
     */
    private static function isHandlerOf(string $handler, string $command): bool
    {
        $isHandler = Reflector::isExistingClass($handler) && Reflector::matchesType(
            $handler,
            CommandHandler::class,
        );

        return $isHandler && Reflector::of($handler)->attribute(Handles::class)->command === $command;
    }

    /**
     * The commands a page or tool may run by their short class name, refusing two of one name; an internal command is
     * left out.
     *
     * @return array<string, class-string<Command>>
     */
    private function byName(): array
    {
        $named = [];

        foreach ($this->journal->commands()->all() as $command) {
            if ($command->hasAttribute(InternalCommand::class)) {
                continue;
            }

            $name = class_basename($command->name);

            foreach (Option::fromArraysValue($named, $name) as $taken) {
                throw CommandNameTaken::for($name, $taken, $command->name);
            }

            $named[$name] = $command->name;
        }

        return $named;
    }
}
