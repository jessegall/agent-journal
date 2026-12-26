<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Subagents;

use App\Engine\Data\JournalDto;

/**
 * Which native child a hook payload is about: its own id in the driver and the driver's session it runs in.
 */
final class NativeSubagentIdentity extends JournalDto
{
    public function __construct(
        public readonly string $occurrence,
        public readonly string $session,
    ) {}
}
