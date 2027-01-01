<?php

declare(strict_types=1);

namespace App\Engine\Health;

use App\Engine\Background\Contracts\BackgroundWork;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Health\Commands\RecordAgentActivity\RecordAgentActivityCommand;
use App\Engine\Health\Commands\RecordHealth\RecordHealthCommand;
use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Override;
use Throwable;

/**
 * Measures the journal every ten seconds from a process of its own, so what holds up the web app or the workers does not
 * hold up the measuring. A gauge that fails is reported and leaves the others alone.
 */
final class HealthMeter implements BackgroundWork
{
    /**
     * The seconds between two readings.
     */
    private const int INTERVAL_SECONDS = 10;

    /**
     * Every gauge, kept from round to round, as some compare with the round before.
     *
     * @var list<HealthGauge>
     */
    private array $gauges;

    private CarbonImmutable $nextAt;

    public function __construct(
        Journal $journal,
        private readonly CommandBus $commands,
        private readonly ExceptionHandler $failures,
    ) {
        $this->gauges = $journal->extensions()->implementing(HealthGauge::class)->make();
        $this->nextAt = CarbonImmutable::now();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(): void
    {
        if ($this->nextAt->isFuture()) {
            return;
        }

        $this->nextAt = CarbonImmutable::now()->addSeconds(self::INTERVAL_SECONDS);

        $readings = [];

        foreach ($this->gauges as $gauge) {
            array_push($readings, ...$this->readingOf($gauge));
        }

        $this->commands->dispatch(new RecordHealthCommand($readings));
        $this->commands->dispatch(new RecordAgentActivityCommand());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(): void {}

    /**
     * What the gauge reads; none when it fails.
     *
     * @param  HealthGauge  $gauge
     * @return Option<HealthReading>
     */
    private function readingOf(HealthGauge $gauge): Option
    {
        try {
            return $gauge->read();
        } catch (Throwable $failure) {
            $this->failures->report($failure);

            return new None();
        }
    }
}
