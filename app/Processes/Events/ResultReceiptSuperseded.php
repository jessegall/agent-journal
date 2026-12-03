<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A run's result receipt was replaced by a newer one.
 */
final readonly class ResultReceiptSuperseded implements ProcessEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $receiptId,
        public string $supersededById,
    ) {}
}
