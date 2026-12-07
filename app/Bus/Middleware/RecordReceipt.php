<?php

declare(strict_types=1);

namespace App\Bus\Middleware;

use App\Bus\AcceptedReceipt;
use App\Bus\Attributes\ReceiptPartition;
use App\Bus\CommandCall;
use App\Bus\Contracts\CommandMiddleware;
use App\Bus\Exceptions\RequestKeyMissing;
use App\Bus\RequestKey;
use App\Resolvers\Shell\ShellReceiptResolver;
use App\Shell\Models\ShellReceipt;
use App\Shell\ReceiptCallerFinder;
use App\Skills\Exceptions\RequestKeyConflict;
use App\Support\CommandRegistry;
use App\Support\Resolver\Attributes\Resolver;
use Closure;

/**
 * Inside the outermost transaction: a request key used for the same write answers its stored result, one used for
 * another write conflicts and an expired one is refused; an unused key stores its result. A receipt partition keys a
 * command at any depth; a command that requires a key is refused without one.
 */
final readonly class RecordReceipt implements CommandMiddleware
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShellReceiptResolver $receipt,

        // ----------[ Dependencies ]----------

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

        if ($partition === null) {
            $this->key->markReceiptTaken();
        }

        return $this->runWithReceipt($call, $key, $next);
    }

    private function key(ReceiptPartition|null $partition, CommandCall $call): string|null
    {
        if ($partition === null) {
            return $this->key->receiptKeyOfCurrentCommand();
        }

        return $this->key->partitionKeyFor($partition->of($call->command()));
    }

    private function runWithReceipt(CommandCall $call, string $key, Closure $next): mixed
    {
        $caller = $this->callers->forCommand($call->name(), $call->actor());
        $receipt = $this->receipt->lockedFor($caller, $call->name(), $key)->resolve();

        if ($receipt !== null) {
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

    private function isMissingRequiredKey(\App\Bus\CommandCall $call): bool
    {
        return $this->registry->requiresRequestKey($call->name()) && $this->key->isMissingForCurrentCommand();
    }
}
