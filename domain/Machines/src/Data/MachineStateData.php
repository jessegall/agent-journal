<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a machine says about itself: its worker, its drivers and what it has free.
 */
final class MachineStateData extends CommandData
{
    /**
     * @param  string  $workerId
     * @param  list<string>  $drivers
     * @param  int  $memoryMegabytes
     * @param  int  $freeMemoryMegabytes
     * @param  int  $freeDiskMegabytes
     * @param  Option<int>  $agentsAtOnce
     */
    public function __construct(
        public readonly string $workerId,
        public readonly array $drivers,
        public readonly int $memoryMegabytes,
        public readonly int $freeMemoryMegabytes,
        public readonly int $freeDiskMegabytes,
        public readonly Option $agentsAtOnce = new None(),
    ) {}

    /**
     * What a machine reports about itself, as one set of facts.
     *
     * @param  string  $workerId
     * @param  list<string>  $drivers
     * @param  int  $memoryMegabytes
     * @param  int  $freeMemoryMegabytes
     * @param  int  $freeDiskMegabytes
     * @param  Option<int>  $agentsAtOnce
     * @return self
     */
    public static function new(
        string $workerId,
        array $drivers,
        int $memoryMegabytes,
        int $freeMemoryMegabytes,
        int $freeDiskMegabytes,
        Option $agentsAtOnce = new None(),
    ): self {
        return new self(
            $workerId,
            $drivers,
            $memoryMegabytes,
            $freeMemoryMegabytes,
            $freeDiskMegabytes,
            $agentsAtOnce,
        );
    }
}
