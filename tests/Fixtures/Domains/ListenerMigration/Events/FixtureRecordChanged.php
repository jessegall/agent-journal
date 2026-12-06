<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ListenerMigration\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

final readonly class FixtureRecordChanged implements Event
{
    use DefersUntilCommit;

    public function __construct(public int $bookId) {}
}
