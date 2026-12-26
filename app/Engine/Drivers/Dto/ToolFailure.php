<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Dto;

use App\Engine\Data\JournalDto;

/**
 * The diagnostic a driver reported for a tool without a finish hook.
 */
final class ToolFailure extends JournalDto
{
    public function __construct(
        public readonly string $toolName,
        public readonly string $callId,
        public readonly string $output,
    ) {}
}
