<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Dtos;

use Spatie\LaravelData\Dto;

/**
 * The frames one pass ticks, in stack and frame order.
 *
 * @deprecated
 */
final class TickBatch extends Dto
{
    /**
     * @param  list<TickCandidate>  $candidates
     */
    public function __construct(public readonly array $candidates) {}

    public function isEmpty(): bool
    {
        return $this->candidates === [];
    }

    public function count(): int
    {
        return count($this->candidates);
    }
}
