<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DataBases;

use App\Engine\Data\JournalDto;

/**
 * Used only inside the code and already a Dto, so the tool leaves it alone.
 */
final class InternalCount extends JournalDto
{
    public function __construct(public readonly int $count) {}
}
