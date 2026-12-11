<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventGroups\Membership\Events;

use Tests\Fixtures\EventGroups\ForeignBase\Events\ForeignBaseEvent;

/**
 * An event that implements the base of another domain.
 */
final readonly class WrongBaseAttached implements ForeignBaseEvent
{
}
