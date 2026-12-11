<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventGroups\ForeignBase\Events;

use App\Engine\Bus\Contracts\BusMessage as Event;

/**
 * The base of the foreign base fixture domain's events.
 */
interface ForeignBaseEvent extends Event {}
