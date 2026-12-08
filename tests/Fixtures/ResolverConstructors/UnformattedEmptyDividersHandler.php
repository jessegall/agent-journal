<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverConstructors;

use App\Support\Time\Contracts\ServerClock;

/**
 * Keeps the dividers of resolvers it no longer has, which the layout takes out.
 */
final readonly class UnformattedEmptyDividersHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    public function now(): string
    {
        return (string) $this->clock->now();
    }
}
