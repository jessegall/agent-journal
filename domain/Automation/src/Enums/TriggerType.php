<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an automation waits for.
 */
enum TriggerType: string
{
    use ComparesSelf;

    case Time = 'time';
    case Said = 'said';
    case Event = 'event';
    case Check = 'check';
}
