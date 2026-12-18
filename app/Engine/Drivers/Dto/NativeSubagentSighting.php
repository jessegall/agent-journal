<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Dto;

use App\Engine\Data\JournalDto;

/**
 * What one hook payload says about a native child: its identity, its kind, the program's session and whether it started.
 */
final class NativeSubagentSighting extends JournalDto
{
    public function __construct(
        public readonly string $occurrence,
        public readonly string $name,
        public readonly string $session,
        public readonly bool $started,
    ) {}

    /**
     * The digest of the program's session the child ran in.
     */
    public function sessionDigest(): string
    {
        return hash('sha256', $this->session);
    }
}
