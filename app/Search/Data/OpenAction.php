<?php

declare(strict_types=1);

namespace App\Search\Data;

use Spatie\LaravelData\Data;

/**
 * The read that opens a hit: the owner's tool and its arguments, such as tasks_read with task_id. The palette
 * follows the same record to its page.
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

    /**
     * @return array{tool: string, arguments: array<string, string|int>}
     */
    public function toArray(): array
    {
        return [
            'tool' => $this->tool,
            'arguments' => $this->arguments,
        ];
    }
}
