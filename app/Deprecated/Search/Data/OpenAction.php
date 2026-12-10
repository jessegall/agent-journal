<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Data;

use Spatie\LaravelData\Data;

/**
 * The read that opens a hit: the owner's tool and its arguments, such as tasks_read with task_id. The palette
 * follows the same record to its page.
 *
 * @deprecated
 */
final class OpenAction extends Data
{
    /**
     * @param  array<string, string|int>  $arguments
     */
    public function __construct(
        public readonly string $tool,
        public readonly array $arguments,
    ) {}
}
