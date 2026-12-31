<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * Reads how many agents run behind the other programs of their machine, so each of their hooks waits for those.
 */
final readonly class AgentPriorityGauge implements HealthGauge
{
    /**
     * How many of them there may be.
     */
    private const int LIMIT = 0;

    public function __construct(private LowPriorityAgents $agents, private ActorNameReader $names) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $names = $this->names->namesOrGone($this->agents->actorIds());
        $causes = array_map(self::causeOf(...), array_values($names));

        return new Some(new HealthReading(HealthMeasure::AgentPriority, count($causes), self::LIMIT, $causes));
    }

    /**
     * The agent, with what puts it right.
     */
    private static function causeOf(string $name): HealthCauseData
    {
        return HealthCauseData::of($name, __('core.engine.health.cause.low_priority'), [
            __('core.engine.health.fact.repair') => __('terminals.health.start_again'),
        ]);
    }
}
