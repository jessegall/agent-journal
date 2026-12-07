<?php

declare(strict_types=1);

namespace App\Http\Accounts;

use App\Bus\Dtos\ReceiptResult;
use App\Resolvers\Shell\ShellReceiptResolver;
use App\Shell\Models\ShellReceipt;
use App\Shell\ReceiptCallerFinder;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The current caller's receipts from the command receipts table, read as the bus receipts the command.
 */
final readonly class CallerReceiptReader
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShellReceiptResolver $receipt,

        // ----------[ Dependencies ]----------

        private ReceiptCallerFinder $callers,

    ) {}

    /**
     * @return list<ReceiptResult>
     */
    public function resultFor(string $command, string $requestKey, string $target): array
    {
        $caller = $this->callers->forCommand($command, $this->callers->current()->actor);
        $receipt = $this->receipt->forCallerRequest($caller, $command, $requestKey)->resolve();

        if ($this->hasNoMatchingReceipt($receipt, $target)) {
            return [];
        }

        return [new ReceiptResult(
            $receipt->status,
            $receipt->result?->reply(),
            (string) $receipt->refusal_code,
            (string) $receipt->refusal_message,
            $receipt->isExpired(),
        )];
    }

    /** @phpstan-assert-if-false !=null $receipt */
    private function hasNoMatchingReceipt(ShellReceipt|null $receipt, string $target): bool
    {
        return $receipt === null || ! $receipt->isForTarget($target);
    }
}
