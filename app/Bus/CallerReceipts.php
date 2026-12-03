<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\CallerReceipts as CallerReceiptsContract;
use App\Bus\Dtos\ReceiptResult;
use App\Shell\Models\ShellReceipt;
use App\Shell\ReceiptCallers;

/**
 * The current caller's receipts from the command receipts table, read as the bus receipts the command.
 */
final readonly class CallerReceipts implements CallerReceiptsContract
{
    public function __construct(private ReceiptCallers $callers) {}

    public function resultFor(string $command, string $requestKey, string $target): array
    {
        $caller = $this->callers->forCommand($command, $this->callers->current()->actor);
        $receipt = ShellReceipt::findReadFor($caller, $command, $requestKey);

        if ($receipt === null || ! $receipt->isForTarget($target)) {
            return [];
        }

        $replied = $receipt->result->value ?? '';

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
