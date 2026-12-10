<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Data;

use Spatie\LaravelData\Data;
use App\Deprecated\Drivers\Hooks\Data\PreToolOutput;

/**
 * @deprecated
 */
final class PreToolBody extends Data
{
    public function __construct(public readonly PreToolOutput $hookSpecificOutput) {}
}
