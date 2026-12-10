<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Data;

use Spatie\LaravelData\Data;

/**
 * The endpoint's answer to the host: what the driver's hook prints, on which stream, and its exit code.
 *
 * @deprecated
 */
final class HookResponse extends Data
{
    public function __construct(
        public readonly string $stdout,
        public readonly string $stderr,
        public readonly int $exitCode,
    ) {}
}
