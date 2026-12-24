<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Support\ServedTimeReader;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\RequestLog\Enums\ServedRequestType;
use Override;

/**
 * Reads how long the journal holds up an agent at each step it takes.
 */
final readonly class AgentStepGauge implements HealthGauge
{
    /**
     * How many seconds a step may take.
     */
    private const int LIMIT_SECONDS = 1;

    /**
     * What the driver of an agent calls at each step it takes.
     */
    private const string HOOKS = '/hooks/';

    public function __construct(private ServedTimeReader $times) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $steps = $this->times->read(ServedRequestType::Program, self::HOOKS);

        return new Some(
            new HealthReading(HealthMeasure::AgentSteps, $steps->seconds, self::LIMIT_SECONDS, $steps->slowest),
        );
    }
}
