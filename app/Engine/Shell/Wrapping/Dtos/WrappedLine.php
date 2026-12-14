<?php

declare(strict_types=1);

namespace App\Engine\Shell\Wrapping\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;

/**
 * A shell line rewritten so each segment that runs a program runs inside the segment wrapper, with those segments.
 */
final class WrappedLine extends JournalDto
{
    /**
     * @param  string  $source
     * @param  list<WrappedSegmentData>  $segments
     */
    public function __construct(
        public readonly string $source,
        public readonly array $segments,
    ) {}

    /**
     * Whether the line runs any segment inside the wrapper.
     */
    public function isWrapped(): bool
    {
        return $this->segments !== [];
    }
}
