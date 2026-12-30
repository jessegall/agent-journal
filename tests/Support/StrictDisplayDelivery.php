<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Bus\Contracts\DisplayDelivery;
use Closure;
use Override;

/**
 * Delivers what is only shown as any other work, so a test fails with the error a running journal would only log.
 */
final readonly class StrictDisplayDelivery implements DisplayDelivery
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function attempt(string $class, Closure $deliver): void
    {
        $deliver();
    }
}
