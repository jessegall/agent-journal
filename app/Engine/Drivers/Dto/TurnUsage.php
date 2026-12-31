<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Options\Option;

/**
 * What the lines a driver printed say of the use of its account: its limits, and the tokens of a turn that ended.
 */
final class TurnUsage extends JournalDto
{
    /**
     * @param  list<UsageLimitData>  $limits
     * @param  Option<int>  $tokens  none while the turn did not end
     */
    public function __construct(
        public readonly array $limits,
        public readonly Option $tokens,
    ) {}
}
