<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Inputs\Data;

use App\Deprecated\Drivers\Hooks\Enums\ToolOutcome;
use Spatie\LaravelData\Data;
use App\Deprecated\Support\Inputs\Data\DriverToolInput;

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
