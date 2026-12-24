<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Support\ContainerLoad;
use App\Engine\Health\Support\ContainerLoadReader;
use App\Engine\Machine\Dto\ProcessorTime;
use App\Engine\Machine\MachineReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * Reads how busy the processors of the machine were since the reading before.
 */
final class ProcessorGauge implements HealthGauge
{
    /**
     * The percent of the processors that may be busy.
     */
    private const int LIMIT_PERCENT = 90;

    /**
     * The times of the reading before.
     *
     * @var Option<ProcessorTime>
     */
    private Option $previous;

    public function __construct(private readonly MachineReader $machine, private readonly ContainerLoadReader $loads)
    {
        $this->previous = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $previous = $this->previous;

        $this->previous = $this->machine->processorTimes();

        return $this->previous
            ->flatMap(static fn (ProcessorTime $now): Option => $previous->flatMap($now->busyPercentSince(...)))
            ->map($this->readingOf(...));
    }

    /**
     * The reading of the processors, with the containers of the journal that keep them busiest.
     */
    private function readingOf(float $percent): HealthReading
    {
        $loads = $this->loads->read();
        $cores = $this->machine->cores()->getOrElse(1);
        $causes = $loads->map($this->loads->heaviestOnProcessor(?, $cores))->getOrElse([]);
        $journalShare = $loads->map(ContainerLoad::processorPercentOf(?, $cores));

        return new HealthReading(
            HealthMeasure::Processor,
            $percent,
            self::LIMIT_PERCENT,
            $causes,
            journalShare: $journalShare,
        );
    }
}
