<?php

declare(strict_types=1);

namespace App\Docker\Data;

use Spatie\LaravelData\Data;

final class ContainerLimit extends Data
{
    private const int UNITS = 1_000_000_000;

    public function __construct(public readonly int $nanoCpus, public readonly int $memoryBytes) {}

    public static function of(float $cores, int $memory): self
    {
        return self::from([
            'nanoCpus' => (int) round($cores * self::UNITS),
            'memoryBytes' => $memory * self::UNITS,
        ]);
    }
}
