<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ListenerMigration\Events;

use App\Deprecated\States\Contracts\Events\Event;

final readonly class FixtureRecordChanged implements Event
{

    public function __construct(public int $bookId) {}
}
