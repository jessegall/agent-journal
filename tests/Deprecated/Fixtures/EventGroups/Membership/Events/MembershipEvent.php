<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventGroups\Membership\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * The base of the membership fixture domain's events.
 */
interface MembershipEvent extends Event {}
