<?php

declare(strict_types=1);

namespace App\Mcp\Events;

use App\Engine\Sessions\Dto\RunOrigin;

/**
 * A tool an agent called was refused before its command changed anything.
 */
final readonly class ToolRefused
{
    public function __construct(public string $toolName, public RunOrigin $origin, public string $reason) {}
}
