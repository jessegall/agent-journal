<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventGroups\Empty\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

/**
 * The only event of a fixture domain that has no base.
 */
final readonly class ItemHappened implements Event
{
    use DefersUntilCommit;
}
