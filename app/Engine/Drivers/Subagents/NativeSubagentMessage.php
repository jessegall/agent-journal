<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Subagents;

use App\Engine\Data\JournalDto;

/**
 * What an agent and a native child of it wrote each other with a tool of their driver: which child, whether it wrote the
 * message or received it, and the words.
 */
final class NativeSubagentMessage extends JournalDto
{
    public function __construct(
        public readonly NativeSubagentIdentity $child,
        public readonly bool $isByChild,
        public readonly string $words,
    ) {}
}
