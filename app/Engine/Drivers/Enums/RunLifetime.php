<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What ends a run of a driver: the journal's own runner once the turn is over, the end of the driver's session, or that
 * end once nothing of the run is left to do, for a driver whose sessions each take one prompt.
 */
enum RunLifetime
{
    use ComparesSelf;

    case Turn;
    case Session;
    case Work;
}
