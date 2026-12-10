<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use Spatie\LaravelData\Data;

/**
 * The launcher bundle a linked folder's stub runs: its version and the SHA-256 it downloads and checks it by.
 *
 * @deprecated
 */
final class TerminalBundleVersionData extends Data
{
    public function __construct(
        public readonly string $version,
        public readonly string $digest,
    ) {}
}
