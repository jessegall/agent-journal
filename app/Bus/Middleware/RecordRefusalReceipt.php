<?php

declare(strict_types=1);

namespace App\Bus\Middleware;

use App\Bus\CommandCall;
use App\Bus\Contracts\CommandMiddleware;
use App\Bus\Contracts\CommandRefusal;
use App\Bus\Contracts\ReceiptRefusal;
use App\Bus\Contracts\Refusals\RefusalRecovery;
use App\Bus\RequestKey;
use App\Resolvers\Shell\ShellReceiptResolver;
use App\Shell\Models\ShellReceipt;
use App\Shell\ReceiptCallerFinder;
use App\Skills\Contracts\Work\StackTransactionRunner;
use App\States\Engine\Enums\RefusalCode;
use App\Support\CommandRegistry;
use App\Support\Resolver\Attributes\Resolver;
use Closure;
use Throwable;

/**
 * Before the transaction: counts how deep each dispatch is nested, so only the outermost command is receipted, and
 * stores the refusal an outermost keyed write got once its transaction has rolled back, in one statement, so a retry
 * with the same key gets the same refusal. A failure that is no refusal stores nothing and the key stays free.
 */
final readonly class RecordRefusalReceipt implements CommandMiddleware
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShellReceiptResolver $receipt,

        // ----------[ Dependencies ]----------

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
        $recovery = $failure instanceof RefusalRecovery ? $failure->recovery() : null;
        $taken = $this->receipt->lockedFor($caller, $call->command()::class, $key)->resolve();

        if ($taken !== null) {
            $taken->refuse($code, $failure->getMessage(), $recovery);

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
        $key = $this->key->receiptKeyOfCurrentCommand();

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
    private function hasKeyedFirstRefusal(string|null $key, \Throwable $failure): bool
    {
        return $key !== null && $this->isFirstRefusal($failure);
    }
}
