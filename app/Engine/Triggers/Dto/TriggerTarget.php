<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Triggers\Data\TriggerChipData;

/**
 * What a condition points at, as it reads now.
 */
final class TriggerTarget extends JournalDto
{
    /**
     * @param  list<TriggerChipData>  $chips  the values as the row of the condition shows them
     * @param  string  $moment  when it holds, in a few words an agent reads
     */
    public function __construct(public readonly array $chips, public readonly string $moment) {}
}
