<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\DisposableAgents\Attributes\MayBeEmpty;

/**
 * One answer a question offers.
 */
final class OfferedAnswer extends JournalDto
{
    public function __construct(
        public readonly string $label,
        #[MayBeEmpty]
        public readonly string $meaning,
    ) {}
}
