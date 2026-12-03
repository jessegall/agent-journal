<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventProducers\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

/**
 * A migrated row fact: only FixtureTask::finish raises it.
 */
final readonly class FixtureFinished implements Event
{
    use DefersUntilCommit;

    public function __construct(public string $taskId) {}
}
