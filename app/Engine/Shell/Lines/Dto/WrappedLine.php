<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A shell line with the shell executor in front of its commands, and the segments it wrapped.
 */
final class WrappedLine extends JournalDto
{
    /**
     * @param  string  $source
     * @param  list<WrappedSegmentData>  $segments
     */
    public function __construct(
        public readonly string $source,
        #[DataCollectionOf(WrappedSegmentData::class)]
        public readonly array $segments,
    ) {}

    /**
     * Whether a segment of the line runs inside the shell executor.
     */
    public function isWrapped(): bool
    {
        return $this->segments !== [];
    }
}
