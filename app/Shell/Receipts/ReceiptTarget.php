<?php

declare(strict_types=1);

namespace App\Shell\Receipts;

use App\Bus\Contracts\ReceiptCommand;

/**
 * @deprecated
 */
final readonly class ReceiptTarget
{
    private ReceiptCommand|null $command;

    public function __construct(object $command)
    {
        $this->command = $command instanceof ReceiptCommand ? $command : null;
    }

    public function key(): string|null
    {
        return $this->command?->receiptKey();
    }
}
