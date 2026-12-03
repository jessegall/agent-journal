<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Contracts\HomeDestination;

/**
 * Home's destination while no domain offers one: Home shows its own page.
 */
final readonly class NoHomeDestination implements HomeDestination
{
    public function address(): string|null
    {
        return null;
    }
}
