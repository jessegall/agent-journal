<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\PreviousImageKeys;
use Override;

/**
 * Reads which drivers start on the agent image of the version before, as making their new one failed.
 */
final readonly class EarlierAgentImageGauge implements HealthGauge
{
    /**
     * Every driver is to start on its own image.
     */
    private const int LIMIT = 0;

    public function __construct(private AccountProviderRegistry $providers, private PreviousImageKeys $previous) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $causes = [];

        foreach ($this->providers->all() as $provider) {
            if ($this->previous->has($provider->key())) {
                $reason = __('core.engine.health.cause.agent_image');

                $causes[] = HealthCauseData::of($provider->label(), $reason);
            }
        }

        return new Some(new HealthReading(HealthMeasure::AgentImages, count($causes), self::LIMIT, $causes));
    }
}
