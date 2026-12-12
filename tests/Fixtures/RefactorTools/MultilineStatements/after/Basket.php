<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MultilineStatements;

/**
 * A basket, with a statement of several lines touching its neighbours.
 */
final class Basket
{
    /**
     * The fruit in the basket.
     */
    public function fruit(): array
    {
        $count = 2;

        $fruit = [
            'apple' => $count,
            'pear' => 1,
        ];

        $total = array_sum($fruit);

        return [...$fruit, 'total' => $total];
    }
}
