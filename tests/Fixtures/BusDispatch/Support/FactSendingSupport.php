<?php

declare(strict_types=1);

namespace Tests\Fixtures\BusDispatch\Support;

use App\Deprecated\Bus\Results\ResultFrameFactory;
use stdClass;

/**
 * A support class that hands a fact to the bus itself instead of giving it back to its handler: found.
 */
final readonly class FactSendingSupport
{
    public function __construct(private ResultFrameFactory $replies) {}

    public function close(): void
    {
        $this->replies->afterCommit(new stdClass());
    }
}
