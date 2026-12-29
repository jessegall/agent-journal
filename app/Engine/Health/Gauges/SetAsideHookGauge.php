<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\HookEventLog;
use Override;

/**
 * Reads how many hooks of agents stay aside for good, so their steps are missing.
 */
final readonly class SetAsideHookGauge implements HealthGauge
{
    public function __construct(private HookEventLog $events) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        return new Some(new HealthReading(HealthMeasure::SetAsideHooks, $this->events->countSetAsideForGood(), 0, []));
    }
}
