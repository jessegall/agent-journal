<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

final class ContainerLimit extends JournalDto
{
    private const int UNITS = 1_000_000_000;

    /**
     * @param  int  $nanoCpus
     * @param  int  $memoryBytes
     * @param  Option<int>  $cpuShares
     */
    public function __construct(
        public readonly int $nanoCpus,
        public readonly int $memoryBytes,
        public readonly Option $cpuShares = new None(),
    ) {}

    /**
     * The same limit with a relative processor weight.
     */
    public function withCpuShares(int $shares): self
    {
        return clone ($this, ['cpuShares' => new Some($shares)]);
    }

    /**
     * The limit for this many CPU cores and this much memory, in Docker's units.
     */
    public static function of(float $cores, int $memory): self
    {
        return self::ofBytes($cores, $memory * self::UNITS);
    }

    /**
     * The limit for this many CPU cores and this many bytes of memory.
     */
    public static function ofBytes(float $cores, int $memoryBytes): self
    {
        return new self((int) round($cores * self::UNITS), $memoryBytes);
    }
}
