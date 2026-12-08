<?php

declare(strict_types=1);

namespace Tests\Fixtures\RecordIdentities;

use App\States\Contracts\Events\Event;

final readonly class SplitRecordEvent implements Event
{

    public function __construct(public string $type, public string $id) {}
}
