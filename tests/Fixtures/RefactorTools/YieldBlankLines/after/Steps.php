<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\YieldBlankLines;

use Generator;

final class Steps
{
    public function stepsOf(int $count): Generator
    {
        $first = $count + 1;

        yield $first;
        yield $count;

        $last = yield new Step(
            $count,
            $first,
        );

        return $last;
    }
}
