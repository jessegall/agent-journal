<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Data;

use Spatie\LaravelData\Data;

/**
 * @deprecated
 */
final class ContextBody extends Data
{
    public function __construct(public readonly ContextOutput $hookSpecificOutput) {}
}
