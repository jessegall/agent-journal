<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Data;

use App\Engine\Data\JournalData;

/**
 * A journal tool that refused its call in a run: the tool's name and the reason it gave.
 */
final class ToolRefusalData extends JournalData
{
    public function __construct(
        public readonly string $toolName,
        public readonly string $reason,
    ) {}
}
