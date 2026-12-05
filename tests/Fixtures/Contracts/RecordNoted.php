<?php

declare(strict_types=1);

namespace Tests\Fixtures\Contracts;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

/**
 * The fact a RaisingRecord raises when a transaction listener notes it.
 */
final readonly class RecordNoted implements Event
{
    use DefersUntilCommit;

    public function __construct(public int $recordId) {}
}
