<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventGroups\Membership\Events;

use App\States\Contracts\Events\Event;

/**
 * An event with no base.
 */
final readonly class RecordAddedWithoutBase implements Event
{
}
