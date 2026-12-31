<?php

declare(strict_types=1);

namespace App\Engine\Recordings\Dto;

use Carbon\CarbonImmutable;

/**
 * A recording of the journal, which every program follows until its end.
 */
final readonly class Recording
{
    public function __construct(public string $id, public CarbonImmutable $endsAt) {}

    /**
     * Whether its time is over.
     */
    public function isOver(): bool
    {
        return CarbonImmutable::now()->greaterThanOrEqualTo($this->endsAt);
    }
}
