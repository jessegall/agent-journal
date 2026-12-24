<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\TerminalRequestCounter;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * Reads how long the hooks of the terminals take.
 */
final readonly class TerminalHookGauge implements HealthGauge
{
    /**
     * How many seconds the answer may take.
     */
    private const int LIMIT_SECONDS = 1;

    public function __construct(private TerminalRequestCounter $counter) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $seconds = $this->counter->secondsPerReply();

        return new Some(new HealthReading(HealthMeasure::TerminalHooks, $seconds, self::LIMIT_SECONDS));
    }
}
