<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;

/**
 * The value a store keeps: a number, a text, or yes or no.
 */
final class StoreValueData extends JournalData
{
    public function __construct(public readonly mixed $value) {}
}
