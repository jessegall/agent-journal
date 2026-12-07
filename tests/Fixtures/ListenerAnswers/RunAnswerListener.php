<?php

declare(strict_types=1);

namespace Tests\Fixtures\ListenerAnswers;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\TransactionResultListener;
use Generator;
use stdClass;

/**
 * A listener inside the transaction whose answers run, because it is a result listener.
 */
#[InCommandTransaction]
final readonly class RunAnswerListener implements TransactionResultListener
{
    public function handle(stdClass $event): Generator
    {
        yield $event;
    }
}
