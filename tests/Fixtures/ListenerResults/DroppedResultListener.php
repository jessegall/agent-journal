<?php

declare(strict_types=1);

namespace Tests\Fixtures\ListenerResults;

use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\Events\Listener;
use Generator;
use stdClass;

/**
 * A listener inside the transaction whose results are dropped: it yields and returns, yet is no result listener.
 */
#[InCommandTransaction]
final readonly class DroppedResultListener implements Listener
{
    public function handle(stdClass $event): Generator
    {
        yield $event;
    }

    public function handleOther(stdClass $event): stdClass
    {
        return $event;
    }

    public function handleQuiet(stdClass $event): void {}
}
