<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;

final class ContainerLimit extends JournalDto
{
    /**
     * The units.
     */
    private const int UNITS = 1_000_000_000;

    public function __construct(public readonly int $nanoCpus, public readonly int $memoryBytes) {}

    /**
     * The limit for this many CPU cores and this much memory, in Docker's units.
     */
    public static function of(float $cores, int $memory): self
    {
        return self::from(['nanoCpus' => (int) round($cores * self::UNITS), 'memoryBytes' => $memory * self::UNITS]);
    }
}
