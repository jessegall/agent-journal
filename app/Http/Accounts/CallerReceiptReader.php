<?php

declare(strict_types=1);

namespace App\Http\Accounts;

use App\Bus\Dtos\ReceiptResult;
use App\Resolvers\Shell\CallerReceiptResolver;
use App\Shell\Dtos\Support\CallerRequestSelection;
use App\Shell\Models\ShellReceipt;
use App\Shell\ReceiptCallerFinder;

/**
 * The current caller's receipts from the command receipts table, read as the bus receipts the command.
 */
final readonly class CallerReceiptReader
{
    public function __construct(
        private ReceiptCallerFinder $callers,
    ) {}

    /**
     * @return list<ReceiptResult>
     */
    public function resultFor(string $command, string $requestKey, string $target): array
    {
        $caller = $this->callers->forCommand($command, $this->callers->current()->actor);
        $selection = new CallerRequestSelection($caller, $command, $requestKey);
        $stored = CallerReceiptResolver::of($selection)->resolve();
        $found = $stored->filter(static fn (ShellReceipt $receipt) => $receipt->isForTarget($target));

        if ($found->isEmpty()) {
            return [];
        }

        $receipt = $found->get();

        return [new ReceiptResult(
            $receipt->status,
            $receipt->result?->reply(),
            (string) $receipt->refusal_code,
            (string) $receipt->refusal_message,
            $receipt->isExpired(),
        )];
    }
}
