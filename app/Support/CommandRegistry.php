<?php

declare(strict_types=1);

namespace App\Support;

use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\ReceiptPartition;
use App\Bus\CommandCall;
use App\Bus\CommandDeclarationSet;
use App\Bus\CommandOwner;
use App\Bus\Contracts\PipelineRunner;
use App\Bus\Dtos\EffectiveCommand;
use App\Bus\Enums\CommandEntry;
use App\Bus\Pipes\CheckCommandHandler;
use App\Bus\Pipes\CheckCommandMiddleware;
use App\Bus\Pipes\CheckHandlerScope;
use App\Bus\Pipes\ReadCommandHandler;
use App\Bus\Pipes\RegisterCommand;
use App\Bus\RegisteredCommand;
use App\Bus\RegisteredMiddleware;
use App\States\Engine\Enums\CommandAdmissionStage;
use App\States\Engine\Enums\CommandEffectType;
use PhpOption\None;
use PhpOption\Option;

/**
 * Every registered command with its handler, owner and middleware, checked once at start-up so a wrong declaration
 * stops the application before any command runs. It holds class names and values only.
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
                CheckCommandHandler::class,
                CheckHandlerScope::class,
                CheckCommandMiddleware::class,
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

    /**
     * The policy and access an application command declares; null for a trusted command.
     */
    public function authorizeOf(string $command): Authorize|null
    {
        return $this->entry($command)->authorize;
    }

    /**
     * The policy and access of a registered application command; none for an unknown or a trusted command.
     *
     * @return Option<Authorize>
     */
    public function applicationAuthorizeOf(string $command): Option
    {
        if (! $this->has($command)) {
            return None::create();
        }

        return Option::fromValue($this->entry($command)->authorize);
    }

    /**
     * The entry the command belongs to; an application command unless it declares a trusted one.
     */
    public function entryOf(string $command): CommandEntry
    {
        return $this->entry($command)->entry;
    }

    /** @return Option<CommandEntryAttribute> */
    public function runContextOf(string $command): Option
    {
        return Option::fromValue($this->commands[$command]->runContext ?? null);
    }

    /**
     * Whether the command is an application command, the kind a user or an agent may ask for.
     */
    public function isApplicationCommand(string $command): bool
    {
        return $this->entryOf($command) === CommandEntry::Application;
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

    public function effective(CommandCall $call, CommandAdmissionStage $stage): EffectiveCommand
    {
        $registered = $this->entry($call->name());

        return new EffectiveCommand($call->command(), $registered->effect, $registered->authorize, $stage);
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

    /**
     * The Laravel rules of each ruled property, the type rule first; empty when the command declares none.
     *
     * @return array<string, list<string|object>>
     */
    public function rulesFor(string $command): array
    {
        return $this->entry($command)->rules;
    }

    private function entry(string $command): RegisteredCommand
    {
        return $this->commands[$command];
    }
}
