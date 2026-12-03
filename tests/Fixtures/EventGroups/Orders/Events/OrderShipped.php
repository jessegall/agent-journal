<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventGroups\Orders\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

/**
 * An event with no base.
 */
final readonly class OrderShipped implements Event
{
    use DefersUntilCommit;
}
