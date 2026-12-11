<?php

declare(strict_types=1);

namespace Tests\Fixtures\ListenerResults;

use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\TransactionResultListener;
use Generator;
use stdClass;

/**
 * A listener inside the transaction whose results run, because it is a result listener.
 */
#[InCommandTransaction]
final readonly class RunResultListener implements TransactionResultListener
{
    public function handle(stdClass $event): Generator
    {
        yield $event;
    }
}
