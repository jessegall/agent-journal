<?php

declare(strict_types=1);

namespace App\Engine\Domains\Data;

use App\Engine\Data\JournalData;

/**
 * One part of a shipped record and the text that stands for its value.
 */
final class ShippedPartValueData extends JournalData
{
    public function __construct(
        public readonly string $part,
        public readonly string $value,
    ) {}
}
