<?php

declare(strict_types=1);

namespace Tests\Fixtures\AfterCommitByHand;

use App\Deprecated\Bus\Results\AfterCommit;
use Generator;
use Tests\Fixtures\HandlerAnswerType\CardDrawn;

/**
 * A handler that asks one fact to defer itself and builds the other's AfterCommit by hand.
 */
final readonly class AfterCommitByHand
{
    /**
     * @return Generator<int, AfterCommit, null, null>
     */
    public function handle(): Generator
    {
        yield new CardDrawn()->afterCommit();

        yield new AfterCommit(new CardDrawn());

        return null;
    }
}
