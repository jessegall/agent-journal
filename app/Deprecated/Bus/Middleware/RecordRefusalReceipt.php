<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Bus\Contracts\ReceiptRefusal;
use App\Deprecated\Bus\OptionalRefusalRecovery;
use App\Deprecated\Bus\RequestKey;
use App\Deprecated\Resolvers\Shell\LockedCallerReceiptResolver;
use App\Deprecated\Shell\Dtos\Support\CallerRequestSelection;
use App\Deprecated\Shell\Models\ShellReceipt;
use App\Deprecated\Shell\ReceiptCallerFinder;
use App\Deprecated\Skills\Contracts\Work\StackTransactionRunner;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use App\Deprecated\Support\CommandRegistry;
use Closure;
use Throwable;

/**
 * Before the transaction: counts how deep each dispatch is nested, so only the outermost command is receipted, and
 * stores the refusal an outermost keyed write got once its transaction has rolled back, in one statement, so a retry
 * with the same key gets the same refusal. A failure that is no refusal stores nothing and the key stays free.
 *
 * @deprecated
 */
final readonly class RecordRefusalReceipt implements CommandMiddleware
{
    public function __construct(
        private RequestKey $key,
        private ReceiptCallerFinder $callers,
        private CommandRegistry $registry,
        private StackTransactionRunner $transaction,
    ) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        return $this->key->dispatching(fn () => $this->dispatchKeepingRefusal($call, $next));
    }

    /**
     * Stores the refusal a write got after its transaction rolled back; when the write ran inside a transaction it
     * joined, nothing rolled back, so the key it took is marked refused instead.
     */
    private function recordRefusal(CommandCall $call, string $key, Throwable $failure): void
    {
        $code = RefusalCode::of($failure);
        $caller = $this->callers->forCommand($call->name(), $call->actor());
        $recovery = new OptionalRefusalRecovery($failure)->recovery();
        $selection = new CallerRequestSelection($caller, $call->command()::class, $key);
        $taken = LockedCallerReceiptResolver::of($selection)->resolve();

        if ($taken->isDefined()) {
            $taken->get()->refuse($code, $failure->getMessage(), $recovery);

            return;
        }

        ShellReceipt::create($caller, $key, $call->command(), $this->registry->retentionOf($call->name()))
            ->refuse($code, $failure->getMessage(), $recovery);
    }

    /**
     * A refusal the write got now, not one its key's receipt gave, which already has one.
     */
    private function isFirstRefusal(Throwable $failure): bool
    {
        return $failure instanceof CommandRefusal && ! $failure instanceof ReceiptRefusal;
    }

    /**
     * @param  Closure(CommandCall): mixed  $next
     */
    private function dispatchKeepingRefusal(CommandCall $call, Closure $next): mixed
    {
        $key = $this->key->keyOfCurrentCommand();

        try {
            return $next($call);
        } catch (Throwable $failure) {
            if ($this->hasKeyedFirstRefusal($key, $failure)) {
                // The command's transaction rolled back, so the refusal is kept in a transaction of its own.
                $this->transaction->run(fn () => $this->recordRefusal($call, $key, $failure));
            }

            throw $failure;
        }
    }

    /** @phpstan-assert-if-true !=null $key */
    private function hasKeyedFirstRefusal(string|null $key, Throwable $failure): bool
    {
        return $key !== null && $this->isFirstRefusal($failure);
    }
}
