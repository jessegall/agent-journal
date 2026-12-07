<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Bus\Attributes\RunContext;
use App\Bus\CommandDeclarationSet;
use App\Bus\Contracts\Pipe;
use App\Bus\DeclaredCommand;
use App\Bus\Exceptions\CommandDeclarationInvalid;
use App\Bus\PropertyRuleReader;
use App\Bus\RegisteredCommand;
use App\Bus\RegisteredMiddleware;
use App\States\Engine\Enums\MiddlewareStage;
use App\Support\CommandRegistry;

/**
 * Registers every checked command with its handler, owner, attributes, property rules and the middleware it passes,
 * ordered by stage, then owner order, then declaration order.
 */
final readonly class RegisterCommand implements Pipe
{
    public function __construct(private PropertyRuleReader $propertyRules) {}

    public function handle(CommandDeclarationSet $declarations): CommandRegistry
    {
        $registered = [];

        foreach ($declarations->commands as $declared) {
            $registered[$declared->command] = $this->register($declared, $declarations);
        }

        return CommandRegistry::of($registered);
    }

    private function register(DeclaredCommand $declared, CommandDeclarationSet $declarations): RegisteredCommand
    {
        $middleware = $this->middlewareFor($declared, $declarations);
        $rules = $this->propertyRules->of($declared->declaration());
        $runContext = $this->runContextOf($declared);

        return new RegisteredCommand(
            handler: $declared->handler,
            owner: $declared->owner->name,
            readsOneSnapshot: $declared->needsSnapshot(),
            effect: $declared->effect(),
            requiresRequestKey: $declared->isRequestKeyRequired(),
            isActorScopedReceipt: $declared->hasActorScopedReceipt(),
            retention: $declared->retention(),
            middleware: $middleware,
            rules: $rules,
            authorize: $declared->authorize,
            entry: $declared->entry,
            receiptPartition: $declared->receiptPartition(),
            runContext: $runContext,
        );
    }

    private function runContextOf(DeclaredCommand $declared): RunContext|null
    {
        $context = RunContext::ofHandler($declared->handler)->getOrElse(null);

        if ($this->hasInvalidContext($declared, $context)) {
            throw CommandDeclarationInvalid::for($declared->handler, 'RunContext needs the command entry and a reason');
        }

        return $context;
    }

    private function hasInvalidContext(DeclaredCommand $declared, RunContext|null $context = null): bool
    {
        return $context !== null && ($context->entry !== $declared->entry || trim($context->reason) === '');
    }

    /**
     * @return list<RegisteredMiddleware>
     */
    private function middlewareFor(DeclaredCommand $declared, CommandDeclarationSet $declarations): array
    {
        $order = array_flip(array_map(static fn ($one) => $one->name, $declarations->owners));

        $middleware = array_filter(
            $declarations->middleware,
            static fn (RegisteredMiddleware $entry) => $entry->appliesTo(
                $declared->command,
                $declared->owner->domainClass,
            ),
        );

        $applying = array_values($middleware);

        $ranks = [];

        foreach ($applying as $index => $entry) {
            $ranks[$index] = self::rankOf($entry, $order, $index);
        }

        asort($ranks);

        return array_map(fn (int $index) => $applying[$index], array_keys($ranks));
    }

    /**
     * Where the middleware runs among the others: its stage first, then its owner's place, then its declaration's
     * place, as one whole number to sort by.
     *
     * @param  array<string, int>  $order
     */
    private static function rankOf(RegisteredMiddleware $entry, array $order, int $index): int
    {
        $stage = $entry->runsIn(MiddlewareStage::BeforeTransaction) ? 0 : 1_000_000_000;

        return $stage + $order[$entry->owner] * 100_000 + $index;
    }
}
