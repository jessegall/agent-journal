<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InteractsWithBus;

/**
 * A class that never runs a child, which the tool leaves alone.
 */
final class Calm
{
    public function name(): string
    {
        return 'calm';
    }
}
