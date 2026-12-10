<?php

declare(strict_types=1);

namespace App\Deprecated\States\Dtos\Support;

/**
 * The next batch of ticking open stacks from a stack id on, at most this many.
 *
 * @deprecated
 */
final readonly class TickingStackSelection
{
    public function __construct(
        public string $stackId,
        public int $limit,
    ) {}
}
