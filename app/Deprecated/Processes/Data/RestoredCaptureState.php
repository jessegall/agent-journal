<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Processes\Enums\CaptureStatus;
use Spatie\LaravelData\Data;
use App\Deprecated\Processes\Data\SegmentCapture;

/**
 * What checking a run's restored output answers: the capture state of each of its segments.
 *
 * @deprecated
 */
final class RestoredCaptureState extends Data
{
    /**
     * @param  list<SegmentCapture>  $segments
     */
    public function __construct(public readonly array $segments) {}

    /**
     * @return list<CaptureStatus>
     */
    public function states(): array
    {
        return array_map(fn (SegmentCapture $segment) => $segment->status, $this->segments);
    }

    /**
     * @return array<string, string> segment id => capture state
     */
    public function toArray(): array
    {
        $states = [];

        foreach ($this->segments as $segment) {
            $states[$segment->segmentId] = $segment->status->value;
        }

        return $states;
    }
}
