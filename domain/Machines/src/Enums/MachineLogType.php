<?php

declare(strict_types=1);

namespace Domain\Machines\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the log of the machines keeps of one.
 */
enum MachineLogType: string
{
    use ComparesSelf;

    case Connected = 'connected';
    case Refused = 'refused';
    case Allowed = 'allowed';
    case Removed = 'removed';
    case RemovedUnclean = 'removed_unclean';
    case SomebodyWorks = 'somebody_works';
    case NobodyWorks = 'nobody_works';
    case TakesByItself = 'takes_by_itself';
    case TakesNamedOnly = 'takes_named_only';
}
