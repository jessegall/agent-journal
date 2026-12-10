<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Data;

use Spatie\LaravelData\Data;
use App\Deprecated\Drivers\Hooks\Data\ContextOutput;

/**
 * @deprecated
 */
final class ContextBody extends Data
{
    public function __construct(public readonly ContextOutput $hookSpecificOutput) {}
}
