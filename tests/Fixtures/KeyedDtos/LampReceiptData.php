<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeyedDtos;

use App\Engine\Data\JournalData;

/**
 * The receipt of an order.
 */
final class LampReceiptData extends JournalData
{
    public function __construct(public readonly string $colour) {}
}
