<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DataBases\Data;

use App\Engine\Data\JournalData;

/**
 * Used only inside the code and lies in a Data folder, so it becomes a Dto with a shorter name.
 */
final class InternalWeightData extends JournalData
{
    public function __construct(public readonly int $grams) {}
}
