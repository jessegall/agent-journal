<?php

declare(strict_types=1);

namespace Tests\Fixtures\AfterCommitByHand;

use App\Bus\Results\AfterCommit;
use Generator;
use Tests\Fixtures\HandlerAnswerType\CardDrawn;

/**
 * A handler that defers one fact through the fact itself and builds the other's AfterCommit by hand.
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
