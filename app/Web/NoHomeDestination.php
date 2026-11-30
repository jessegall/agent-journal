<?php

declare(strict_types=1);

namespace App\Web;

use App\Web\Contracts\HomeDestination;

/**
 * Home's destination while no domain offers one, such as with the chat switched off: Home shows its own page.
 */
final readonly class NoHomeDestination implements HomeDestination
{
    public function address(): string|null
    {
        return null;
    }
}
