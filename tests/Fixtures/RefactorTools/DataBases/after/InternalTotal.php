<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DataBases;

use App\Engine\Data\JournalDto;

/**
 * Used only inside the code, so it needs the Dto base.
 */
final class InternalTotal extends JournalDto
{
    public function __construct(public readonly int $total) {}
}
