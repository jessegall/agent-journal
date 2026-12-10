<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipes;

use App\Deprecated\Bus\CommandDeclarationSet;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\DeclaredCommand;
use App\Deprecated\Bus\RegisteredCommand;
use App\Deprecated\Bus\RegisteredMiddleware;
use App\Deprecated\States\Engine\Enums\MiddlewareStage;
use App\Deprecated\Support\CommandRegistry;

/**
 * Registers every checked command with its handler, owner, attributes and the middleware it passes,
 * ordered by stage, then owner order, then declaration order.
 *
 * @deprecated
 */
final readonly class RegisterCommand implements Pipe
{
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

        return new RegisteredCommand(
            handler: $declared->handler,
            owner: $declared->owner->name,
            readsOneSnapshot: $declared->needsSnapshot(),
            effect: $declared->effect(),
            requiresRequestKey: $declared->isRequestKeyRequired(),
            isActorScopedReceipt: $declared->hasActorScopedReceipt(),
            retention: $declared->retention(),
            middleware: $middleware,
            receiptPartition: $declared->receiptPartition(),
        );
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
