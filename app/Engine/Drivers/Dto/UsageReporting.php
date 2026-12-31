<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Which of an account's limits and tokens the runs of a driver report, and why they report the others not.
 */
final class UsageReporting extends JournalDto
{
    /**
     * @param  Option<string>  $withoutLimits  why no run reports the limits; none when they do
     * @param  Option<string>  $withoutTokens  why no run reports the tokens; none when they do
     */
    public function __construct(
        public readonly Option $withoutLimits = new None(),
        public readonly Option $withoutTokens = new None(),
    ) {}
}
