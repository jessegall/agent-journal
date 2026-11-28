<?php

declare(strict_types=1);

namespace App\Hosts\Values;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A genuine failure of the host's calls, apart from heartbeat silence: the route with its ids left out, when calls
 * on it first failed, and the status number of the latest; the raw reason stays in the host's restricted diagnostics.
 */
final class HostLinkFailure extends Data
{
    public function __construct(
        public readonly string $route,
        public readonly CarbonImmutable $since,
        public readonly int $status,
    ) {}
}
