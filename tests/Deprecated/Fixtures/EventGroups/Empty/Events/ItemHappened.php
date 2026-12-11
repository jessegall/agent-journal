<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventGroups\Empty\Events;

use App\Engine\Bus\Contracts\BusMessage as Event;

/**
 * The only event of a fixture domain that has no base.
 */
final readonly class ItemHappened implements Event
{
}
