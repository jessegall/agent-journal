<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Counting\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

/**
 * One subject was seen, which the counting state of that subject counts.
 */
final readonly class SubjectSeen implements Event
{
    use DefersUntilCommit;

    public function __construct(public string $subject) {}
}
