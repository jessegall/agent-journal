<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Events\ProcessEvent;
/**
 * A run's result receipt was replaced by a newer one.
 *
 * @deprecated
 */
final readonly class ResultReceiptSuperseded implements ProcessEvent
{
    public function __construct(
        public string $receiptId,
        public string $supersededById,
    ) {}
}
