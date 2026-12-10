<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Data;

use Spatie\LaravelData\Data;

/**
 * A reserved turn the dispatcher hands to the driver owner, as one line on the owner's control socket.
 *
 * @deprecated
 */
final class KeptHandOver extends Data
{
    public function __construct(
        public readonly string $sessionId,
        public readonly string $turnId,
    ) {}
}
