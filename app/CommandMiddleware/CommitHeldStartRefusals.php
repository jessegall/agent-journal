<?php

declare(strict_types=1);

namespace App\CommandMiddleware;

use App\Bus\CommandCall;
use App\Bus\CommandNesting;
use App\Bus\Contracts\CommandMiddleware;
use App\Bus\Transaction;
use App\Sessions\HeldStartRefusals;
use Closure;
use Throwable;

/**
 * Around the outermost command's transaction: once it has rolled back, the refusals of the starts it ran inside it
 * are kept on their records, so a replay of their request ids answers with the receipt.
 */
final readonly class CommitHeldStartRefusals implements CommandMiddleware
{
    public function __construct(
        private CommandNesting $nesting,
        private HeldStartRefusals $heldRefusals,
        private Transaction $transaction,
    ) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        if ($this->nesting->isNested()) {
            return $next($call);
        }

        try {
            return $next($call);
        } catch (Throwable $failure) {
            if (! $this->transaction->isOpen()) {
                $this->heldRefusals->keep();
            }

            throw $failure;
        } finally {
            $this->heldRefusals->forget();
        }
    }
}
