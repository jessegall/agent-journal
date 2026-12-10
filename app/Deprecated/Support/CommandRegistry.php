<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Bus\Attributes\ReceiptPartition;
use App\Deprecated\Bus\CommandDeclarationSet;
use App\Deprecated\Bus\CommandOwner;
use App\Deprecated\Bus\Contracts\PipelineRunner;
use App\Deprecated\Bus\Pipes\ReadCommandHandler;
use App\Deprecated\Bus\Pipes\RegisterCommand;
use App\Deprecated\Bus\Pipes\ValidateCommandHandler;
use App\Deprecated\Bus\Pipes\ValidateCommandMiddleware;
use App\Deprecated\Bus\RegisteredCommand;
use App\Deprecated\Bus\RegisteredMiddleware;
use App\Deprecated\States\Engine\Enums\CommandEffectType;
use App\Deprecated\Support\ReceiptRetention;

/**
 * Every registered command with its handler, owner and middleware, checked once at start-up so a wrong declaration
 * stops the application before any command runs. It holds class names and values only.
 *
 * @deprecated
 */
final readonly class CommandRegistry
{
    /**
     * @param  array<class-string, RegisteredCommand>  $commands
     */
    private function __construct(private array $commands) {}

    /**
     * Checks every owner's commands, handlers and middleware in these steps and refuses the first wrong declaration.
     *
     * @param  list<CommandOwner>  $owners  Core first, then the domains in bootstrap/domains.php order
     */
    public static function from(array $owners, PipelineRunner $runner): self
    {
        return $runner->runSteps(
            [
                ReadCommandHandler::class,
                ValidateCommandHandler::class,
                ValidateCommandMiddleware::class,
                RegisterCommand::class,
            ],
            new CommandDeclarationSet($owners),
            self::class,
        );
    }

    /**
     * The registry of commands the steps checked.
     *
     * @param  array<class-string, RegisteredCommand>  $commands
     */
    public static function of(array $commands): self
    {
        return new self($commands);
    }

    public function has(string $command): bool
    {
        return isset($this->commands[$command]);
    }

    /**
     * Each command with its handler, as Laravel's dispatcher maps them.
     *
     * @return array<class-string, class-string>
     */
    public function handlerMap(): array
    {
        return array_map(fn (RegisteredCommand $entry) => $entry->handler, $this->commands);
    }

    /**
     * @return class-string
     */
    public function handlerOf(string $command): string
    {
        return $this->entry($command)->handler;
    }

    public function ownerOf(string $command): string
    {
        return $this->entry($command)->owner;
    }

    public function needsSnapshot(string $command): bool
    {
        return $this->entry($command)->readsOneSnapshot;
    }

    public function effectOf(string $command): CommandEffectType
    {
        return $this->entry($command)->effect;
    }

    public function requiresRequestKey(string $command): bool
    {
        return $this->entry($command)->requiresRequestKey;
    }

    public function retentionOf(string $command): ReceiptRetention
    {
        return $this->entry($command)->retention;
    }

    /**
     * The receipt partition the command declares; none for a command receipted under the request's key alone.
     */
    public function receiptPartitionOf(string $command): ReceiptPartition|null
    {
        return $this->entry($command)->receiptPartition;
    }

    /**
     * Whether the command keeps its receipts for the actor across sessions, rather than for one session.
     */
    public function hasActorScopedReceipt(string $command): bool
    {
        return $this->entry($command)->isActorScopedReceipt;
    }

    /**
     * The module middleware a command passes, in order: by stage, then owner order, then declaration order.
     *
     * @return list<RegisteredMiddleware>
     */
    public function middlewareFor(string $command): array
    {
        return $this->entry($command)->middleware;
    }

    private function entry(string $command): RegisteredCommand
    {
        return $this->commands[$command];
    }
}
