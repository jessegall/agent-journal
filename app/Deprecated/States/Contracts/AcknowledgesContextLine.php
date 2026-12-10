<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts;

/**
 * A state that gives context lines with a receipt key and is notified when the reply the agent received held one.
 *
 * @deprecated
 */
interface AcknowledgesContextLine
{
    /**
     * The reply the agent received held the context line given under the receipt key.
     */
    public function acknowledgeContextLine(string $receiptKey): void;
}
