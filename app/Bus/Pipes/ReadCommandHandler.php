<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\CommandEffectAttribute;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command as BaseCommand;
use App\Bus\CommandDeclarationSet;
use App\Bus\CommandGrammar;
use App\Bus\CommandName;
use App\Bus\CommandOwner;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\Pipe;
use App\Bus\DeclaredCommand;
use App\Bus\Exceptions\CommandDeclarationInvalid;
use App\Bus\Support\Exceptions\CommandHandlerMissing;
use App\Bus\Support\Exceptions\CommandListedTwice;
use App\Bus\Support\Exceptions\CommandOperationListedTwice;
use App\Support\Reflection\Reflector;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;

/**
 * Reads every owner's commands against the command grammar and finds each one's handler by its name: a command is
 * listed once, is a final readonly command in its owner's Commands folder, repeats no attribute and has a handler of
 * its own name beside it, in the command's own folder.
 */
final readonly class ReadCommandHandler implements Pipe
{
    private const array SINGLE_ATTRIBUTES = [
        ReadsOneSnapshot::class,
        CommandEffectAttribute::class,
        RequiresRequestKey::class,
        RetainedActorRequestKey::class,
        Authorize::class,
        CommandEntryAttribute::class,
    ];

    public function handle(CommandDeclarationSet $declarations): CommandDeclarationSet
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

        return $declarations->withCommands(array_values($commands));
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
            throw CommandDeclarationInvalid::for($command, 'a command extends App\\Bus\\Command');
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

        $handler = self::handlerNamedFor($command);

        if (! Reflector::exists($handler)) {
            throw CommandHandlerMissing::for($command, $handler);
        }

        return $handler;
    }

    /**
     * The handler a command has beside it in its own folder: App\X\Commands\Close\CloseCommand is handled by
     * App\X\Commands\Close\CloseHandler.
     */
    private static function handlerNamedFor(string $command): string
    {
        return Str::beforeLast($command, 'Command').'Handler';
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
