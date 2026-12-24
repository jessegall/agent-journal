<?php

declare(strict_types=1);

namespace App\Engine\Health\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Health\Data\HealthCauseData;

/**
 * How long requests took lately: the time half of them stayed under, and the addresses that took longest.
 */
final class ServedTime extends JournalDto
{
    /**
     * @param  float  $seconds
     * @param  list<HealthCauseData>  $slowest
     */
    public function __construct(public readonly float $seconds, public readonly array $slowest) {}
}
