<?php

declare(strict_types=1);

namespace Tests\Fixtures\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * The fact a RaisingRecord raises when it is renamed.
 */
final readonly class RecordRenamed implements Event
{

    public function __construct(public int $recordId, public string $name) {}
}
