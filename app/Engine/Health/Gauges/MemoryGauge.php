<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Support\ContainerLoad;
use App\Engine\Health\Support\ContainerLoadReader;
use App\Engine\Machine\Dto\MachineMemory;
use App\Engine\Machine\MachineReader;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * Reads how much memory of the machine is in use, by the journal and by everything beside it.
 */
final readonly class MemoryGauge implements HealthGauge
{
    /**
     * The part of the memory that may be in use.
     */
    private const float LIMIT_SHARE = 0.9;

    public function __construct(private MachineReader $machine, private ContainerLoadReader $loads) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        return $this->machine->memory()->map($this->readingOf(...));
    }

    /**
     * The reading of the memory, with the containers of the journal that take most of it.
     */
    private function readingOf(MachineMemory $memory): HealthReading
    {
        $loads = $this->loads->read();

        $used = $memory->totalBytes - $memory->availableBytes;
        $limit = $memory->totalBytes * self::LIMIT_SHARE;
        $causes = $loads->map($this->loads->heaviestInMemory(...))->getOrElse([]);
        $total = new Some((float) $memory->totalBytes);
        $journalShare = $loads->map(ContainerLoad::memoryOf(...));

        return new HealthReading(
            HealthMeasure::Memory,
            $used,
            $limit,
            $causes,
            $total,
            $journalShare,
        );
    }
}
