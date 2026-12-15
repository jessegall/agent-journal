<?php

declare(strict_types=1);

namespace Tests\Fixtures\MethodDescriptions;

/**
 * A cupboard that says how many shelves it holds.
 */
abstract class Cupboard
{
    /**
     * How many shelves the cupboard holds.
     */
    abstract public function shelves(): int;
}
