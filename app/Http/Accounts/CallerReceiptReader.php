<?php

declare(strict_types=1);

namespace App\Http\Accounts;

use App\Bus\Dtos\ReceiptResult;
use App\Resolvers\Shell\ShellReceiptResolver;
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

        if ($receipt === null || ! $receipt->isForTarget($target)) {
            return [];
        }

        $replied = $receipt->result?->value;

        $resultText = is_array($replied) ? '' : (string) $replied;
        $resultFields = is_array($replied) ? $replied : [];

        return [new ReceiptResult(
            $receipt->status,
            $resultText,
            $resultFields,
            (string) $receipt->refusal_code,
            (string) $receipt->refusal_message,
            $receipt->isExpired(),
        )];
    }
}
