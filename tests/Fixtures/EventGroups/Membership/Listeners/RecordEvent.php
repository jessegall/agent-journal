<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventGroups\Membership\Listeners;

use Tests\Fixtures\EventGroups\Membership\Events\RecordAddedWithoutBase;

/**
 * A listener typed on one event.
 */
final class RecordEvent
{
    public function handle(RecordAddedWithoutBase $event): void {}
}
