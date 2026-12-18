<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\AddTrait\Concerns;

/**
 * Rings the bell.
 */
trait RingsBell
{
    public function ring(): string
    {
        return 'ring';
    }
}
