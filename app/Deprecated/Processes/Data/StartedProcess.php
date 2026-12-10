<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use Spatie\LaravelData\Data;

/**
 * A started process: the number of its output, and a notice for the agent when its line was changed before it ran.
 *
 * @deprecated
 */
final class StartedProcess extends Data
{
    public function __construct(
        public readonly int $output,
        public readonly string|null $notice = null,
    ) {}
}
