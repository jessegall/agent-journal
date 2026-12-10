<?php

declare(strict_types=1);

namespace App\Support\Inputs\Data;

use App\Drivers\Hooks\Enums\ToolOutcome;
use Spatie\LaravelData\Data;

/**
 * @deprecated
 */
final class ToolResult extends Data
{
    public function __construct(
        public readonly string $toolName,
        public readonly ToolOutcome $outcome,
        public readonly DriverToolInput $arguments,
    ) {}
}
