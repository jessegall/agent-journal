<?php

declare(strict_types=1);

namespace Tests\Fixtures\TurnLineJobs;

use App\Engine\Sessions\TurnQueue;

/**
 * No job, yet a new way to the line of the turns.
 */
final class LabelShelves
{
    public function line(): string
    {
        return TurnQueue::CONNECTION;
    }
}
