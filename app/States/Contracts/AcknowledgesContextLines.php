<?php

declare(strict_types=1);

namespace App\States\Contracts;

/**
 * A state that gives context lines with a receipt key and is notified when the reply the agent received held one.
 */
interface AcknowledgesContextLines
{
    public function acknowledgeContextLine(string $receiptKey): void;
}
