<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ListenerMigration\Listeners;

use Tests\Fixtures\Domains\ListenerMigration\Events\FixtureRecordChanged;

final class CountFixtureEvent
{
    public function handle(FixtureRecordChanged $event): void {}
}
