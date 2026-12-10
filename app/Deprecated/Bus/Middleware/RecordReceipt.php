<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Middleware;

use App\Deprecated\Bus\AcceptedReceipt;
use App\Deprecated\Bus\Attributes\ReceiptPartition;
use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Bus\Exceptions\RequestKeyMissing;
use App\Deprecated\Bus\RequestKey;
use App\Deprecated\Resolvers\Shell\LockedCallerReceiptResolver;
use App\Deprecated\Shell\Dtos\Support\CallerRequestSelection;
use App\Deprecated\Shell\Models\ShellReceipt;
use App\Deprecated\Shell\ReceiptCallerFinder;
use App\Deprecated\Skills\Exceptions\RequestKeyConflict;
use App\Deprecated\Support\CommandRegistry;
use Closure;

/**
 * Inside the outermost transaction: a request key used for the same write answers its stored result, one used for
 * another write conflicts and an expired one is refused; an unused key stores its result. A receipt partition keys a
 * command at any depth; a command that requires a key is refused without one.
 *
 * @deprecated
 */
final readonly class RecordReceipt implements CommandMiddleware
{
    public function __construct(
        private RequestKey $key,
        private ReceiptCallerFinder $callers,
        private CommandRegistry $registry,
        private AcceptedReceipt $accepted,
    ) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        if ($this->isMissingRequiredKey($call)) {
            throw RequestKeyMissing::for($call->name());
        }

        $partition = $this->registry->receiptPartitionOf($call->name());

        $key = $this->key($partition, $call);

        if ($key === null) {
            return $next($call);
        }

        return $this->runWithReceipt($call, $key, $next);
    }

    private function key(ReceiptPartition|null $partition, CommandCall $call): string|null
    {
        if ($partition === null) {
            return $this->key->keyOfCurrentCommand();
        }

        return $this->key->partitionKeyFor($partition->of($call->command()));
    }

    private function runWithReceipt(CommandCall $call, string $key, Closure $next): mixed
    {
        $caller = $this->callers->forCommand($call->name(), $call->actor());
        $selection = new CallerRequestSelection($caller, $call->name(), $key);
        $existing = LockedCallerReceiptResolver::of($selection)->resolve();

        if ($existing->isDefined()) {
            $receipt = $existing->get();

            if (! $receipt->admitsCommand($call->command())) {
                throw RequestKeyConflict::for($receipt->request_key);
            }

            return $receipt->replay();
        }

        $receipt = ShellReceipt::create($caller, $key, $call->command(), $this->registry->retentionOf($call->name()));
        $this->accepted->accept($receipt->id);
        $commandReply = $next($call);
        $receipt->complete($commandReply);

        return $commandReply;
    }

    private function isMissingRequiredKey(CommandCall $call): bool
    {
        return $this->registry->requiresRequestKey($call->name()) && $this->key->isMissingForCurrentCommand();
    }
}
