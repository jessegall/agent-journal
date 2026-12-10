<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipes;

use App\Deprecated\Bus\Attributes\CommandEffectAttribute;
use App\Deprecated\Bus\Attributes\Commands\RequiresRequestKey;
use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Bus\Command as BaseCommand;
use App\Deprecated\Bus\CommandDeclarationSet;
use App\Deprecated\Bus\CommandGrammar;
use App\Deprecated\Bus\CommandName;
use App\Deprecated\Bus\CommandOwner;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\DeclaredCommand;
use App\Deprecated\Bus\Exceptions\CommandDeclarationInvalid;
use App\Deprecated\Bus\Support\Exceptions\CommandHandlerMissing;
use App\Deprecated\Bus\Support\Exceptions\CommandListedTwice;
use App\Deprecated\Bus\Support\Exceptions\CommandOperationListedTwice;
use App\Deprecated\Support\ProjectCode;
use App\Engine\Reflection\Reflector;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Checks each owner's commands against the command grammar and reads their declared handlers.
 *
 * @deprecated
 */
final readonly class ReadCommandHandler implements Pipe
{
    private const array SINGLE_ATTRIBUTES = [
        NeedsOneSnapshot::class,
        CommandEffectAttribute::class,
        RequiresRequestKey::class,
        RetainedActorRequestKey::class,
    ];

    public function handle(CommandDeclarationSet $declarations): CommandDeclarationSet
    {
        $commands = $this->readCommands($declarations);

        return $declarations->withCommands($commands);
    }

    /** @return list<DeclaredCommand> */
    private function readCommands(CommandDeclarationSet $declarations): array
    {
        $commands = [];
        $operations = [];

        foreach ($declarations->owners as $owner) {
            $grammar = $declarations->grammarFor($owner);

            foreach ($owner->commands as $command) {
                $key = strtolower($command);

                if ($this->hasClaimedCommand($commands, $key)) {
                    throw CommandListedTwice::for($command);
                }

                // One owner's operation keys stay unique across both layouts, as receipts and logs name commands by it.
                $operationName = CommandName::of($command);
                $operation = $owner->name.':'.strtolower($operationName);

                $listedFirst = $operations[$operation] ?? null;

                if ($listedFirst !== null) {
                    throw CommandOperationListedTwice::for($owner->name, $operationName, $listedFirst, $command);
                }

                $operations[$operation] = $command;

                $handler = $this->handlerOf($grammar, $owner, $command);
                $commands[$key] = DeclaredCommand::read($command, $owner, $handler);
            }
        }

        return array_values($commands);
    }

    /**
     * Checks one command against the grammar and returns its handler.
     *
     * @return class-string
     */
    private function handlerOf(CommandGrammar $grammar, CommandOwner $owner, string $command): string
    {
        if (! $owner->holdsIn('Commands', $command)) {
            throw CommandDeclarationInvalid::for($command, "it is not in {$owner->name}'s Commands folder");
        }

        if (! $this->hasCommandSuffix($command)) {
            throw CommandDeclarationInvalid::for($command, 'its name does not end in Command');
        }

        if (! Reflector::factory()->isSubclassOf($command, Command::class)) {
            throw CommandDeclarationInvalid::for($command, 'it is no class implementing Command');
        }

        $declaration = Reflector::of($command);

        if ($this->hasInvalidHandlerClass($declaration)) {
            throw CommandDeclarationInvalid::for($command, 'a command is a final readonly class');
        }

        if (! $declaration->isSubclassOf(BaseCommand::class)) {
            throw CommandDeclarationInvalid::for($command, 'a command extends App\Deprecated\Bus\Command');
        }

        if ($declaration->implements(ShouldQueue::class)) {
            throw CommandDeclarationInvalid::for(
                $command,
                'queueing a command is not supported yet; take ShouldQueue off',
            );
        }

        foreach (self::SINGLE_ATTRIBUTES as $attribute) {
            if ($this->hasRepeatedAttribute($declaration, $attribute)) {
                throw CommandDeclarationInvalid::for($command, 'it repeats '.class_basename($attribute));
            }
        }

        $problem = $grammar->problemWithProperties($command);

        if ($problem !== null) {
            throw CommandDeclarationInvalid::for($command, $problem);
        }

        return $this->handlerBeside($command);
    }

    /**
     * The one CommandHandler in the command's folder whose handle() takes the command.
     *
     * @return class-string
     */
    private function handlerBeside(string $command): string
    {
        $file = Reflector::of($command)->fileName()->get();
        $beside = ProjectCode::in(dirname($file), CommandHandler::class);
        $handlers = array_values(array_filter($beside, static fn (string $handler) => self::handles($handler, $command)));
        $named = Str::replaceLast('Command', 'Handler', $command);

        return match (count($handlers)) {
            1 => $handlers[0],
            0 => throw CommandHandlerMissing::for($command, $named),
            default => throw CommandDeclarationInvalid::for($command, 'more than one handler takes it'),
        };
    }

    /**
     * Whether the handler's handle() takes the command as its first parameter.
     */
    private static function handles(string $handler, string $command): bool
    {
        if (! method_exists($handler, 'handle')) {
            return false;
        }

        $first = new ReflectionMethod($handler, 'handle')->getParameters()[0] ?? null;
        $type = $first?->getType();

        return $type instanceof ReflectionNamedType && $type->getName() === $command;
    }

    private function hasCommandSuffix(string $command): bool
    {
        return str_ends_with($command, 'Command');
    }

    /** @param  array<array-key, mixed>  $commands */
    private function hasClaimedCommand(array $commands, mixed $key): bool
    {
        return isset($commands[$key]);
    }

    /** @param  \App\Support\Reflection\Reflector<*>  $declaration */
    private function hasInvalidHandlerClass(Reflector $declaration): bool
    {
        return ! $declaration->isFinal() || ! $declaration->isReadOnly();
    }

    /**
     * @param  \App\Support\Reflection\Reflector<*>  $declaration
     * @param  class-string  $attribute
     */
    private function hasRepeatedAttribute(Reflector $declaration, string $attribute): bool
    {
        return count($declaration->attributes($attribute)) > 1;
    }
}
