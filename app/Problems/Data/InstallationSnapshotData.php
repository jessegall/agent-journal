<?php

declare(strict_types=1);

namespace App\Problems\Data;

use Spatie\LaravelData\Data;

/**
 * The installation supervisor's snapshot as it is written: its version, when it was observed and its service rows,
 * each row read and checked on its own.
 */
final class InstallationSnapshotData extends Data
{
    /**
     * @param  list<mixed>  $services
     */
    public function __construct(
        public readonly int $version,
        public readonly string $observedAt,
        public readonly array $services,
    ) {}
}
