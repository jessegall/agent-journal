<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;

/**
 * The link that was made, without its secret: only the browser that asked holds that.
 */
final class GuestLinkReceiptData extends JournalData
{
    public function __construct(
        public readonly string $operationId,
        public readonly string $handle,
        public readonly string $origin,
        public readonly int $minutes,
    ) {}
}
