<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Processes\Enums\CaptureStatus;
use Spatie\LaravelData\Data;
use App\Processes\Dtos\PartCapture;

/**
 * What checking a run's restored output answers: the capture state of each of its parts.
 */
final class RestoredCaptures extends Data
{
    /**
     * @param  list<PartCapture>  $parts
     */
    public function __construct(public readonly array $parts) {}

    /**
     * @return list<CaptureStatus>
     */
    public function states(): array
    {
        return array_map(fn (PartCapture $part) => $part->status, $this->parts);
    }

    /**
     * @return array<string, string> part id => capture state
     */
    public function toArray(): array
    {
        $states = [];

        foreach ($this->parts as $part) {
            $states[$part->partId] = $part->status->value;
        }

        return $states;
    }
}
