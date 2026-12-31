<?php

declare(strict_types=1);

namespace Tests\Fixtures\TurnLineJobs;

use App\Engine\Sessions\TurnQueue;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * A job that puts itself on the line of the turns.
 */
final class CountShelves implements ShouldQueue
{
    public string $connection = TurnQueue::CONNECTION;
}
