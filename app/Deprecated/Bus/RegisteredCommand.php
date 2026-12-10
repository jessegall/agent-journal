<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Attributes\ReceiptPartition;
use App\Deprecated\States\Engine\Enums\CommandEffectType;
use App\Deprecated\Support\ReceiptRetention;

/**
 * One registered command as the bus runs it: its handler, owner, whether it is exported, its isolation, the actor
 * type it requires, whether the engine may run it, whether it runs only under a request key, how long its receipt
 * is kept, and its ordered module middleware.
 *
 * @deprecated
 */
final readonly class RegisteredCommand
{
    /**
     * @param  class-string  $handler
     * @param  list<RegisteredMiddleware>  $middleware
     */
    public function __construct(
        public string $handler,
        public string $owner,
        public bool $readsOneSnapshot,
        public CommandEffectType $effect,
        public bool $requiresRequestKey,
        public bool $isActorScopedReceipt,
        public ReceiptRetention $retention,
        public array $middleware,
        public ReceiptPartition|null $receiptPartition = null,
    ) {}
}
