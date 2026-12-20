<?php

declare(strict_types=1);

namespace Domain\Integrations\RemoteMcp;

use App\Engine\Data\JournalDto;

/**
 * What a remote tool answered: its text, or its values as JSON, and whether it says it failed.
 */
final class RemoteToolResult extends JournalDto
{
    public function __construct(
        public readonly string $text,
        public readonly bool $isFailure,
    ) {}
}
