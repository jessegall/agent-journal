<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DataBases\Dtos;

use App\Engine\Data\JournalDto;

/**
 * Used only inside the code and lies in a Data folder, so it becomes a Dto with a shorter name.
 */
final class InternalWeight extends JournalDto
{
    public function __construct(public readonly int $grams) {}
}
