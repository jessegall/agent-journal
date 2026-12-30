<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Domains\QueryLimit;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\Events\DriverImageBuildFailed;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Turns\WaitingStartFailer;

/**
 * Has each start that waits for the image of a provider fail once its build did.
 */
final readonly class FailStartsOfUnbuiltImage
{
    public function __construct(
        private WaitingStartFailer $failer,
        private AccountProviderRegistry $providers,
    ) {}

    /**
     * Keeps the messages of each of those agents waiting for Resume, with what the build printed.
     */
    public function handle(DriverImageBuildFailed $failed): void
    {
        $running = AgentStart::query()->withStatus(AgentStartStatus::Running)->inPartsById();
        $building = $running->filter(self::isBuildingImage(...));

        foreach ($building->chunk(QueryLimit::RECORD_LIMIT) as $starts) {
            $agents = Agent::query()->forActorIds($starts->pluck('actor_id')->values()->all())->get();
            $actorIds = $agents->filter($this->isOfProvider(?, $failed->providerKey))->pluck('actor_id')->all();

            foreach ($starts->whereIn('actor_id', $actorIds) as $start) {
                $this->failer->fail($start, StartFailureData::ofBuild($failed->output));
            }
        }
    }

    /**
     * Whether the start waits for an image.
     */
    private static function isBuildingImage(AgentStart $start): bool
    {
        return in_array(StartStep::BuildImage, $start->stepsThatAre(StartStepStatus::Running), true);
    }

    /**
     * Whether the agent runs on a driver of the provider.
     */
    private function isOfProvider(Agent $agent, string $providerKey): bool
    {
        return $this->providers->ofDriver($agent->driver)->key() === $providerKey;
    }
}
