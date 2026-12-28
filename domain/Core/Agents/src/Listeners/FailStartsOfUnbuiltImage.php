<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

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
        foreach (AgentStart::query()->withStatus(AgentStartStatus::Running)->inPartsById() as $start) {
            if (! $this->waitsFor($failed->providerKey, $start)) {
                continue;
            }

            $failure = StartFailureData::ofBuild($failed->output);

            $this->failer->fail($start, $failure);
        }
    }

    /**
     * Whether the start waits for the image of the provider; not that of an agent deleted meanwhile.
     */
    private function waitsFor(string $providerKey, AgentStart $start): bool
    {
        $isOfProvider = Agent::query()
            ->forActorId($start->actor_id)
            ->option()
            ->filter(fn (Agent $agent): bool => $this->providers->ofDriver($agent->driver)->key() === $providerKey)
            ->isDefined();

        return $isOfProvider && in_array(StartStep::BuildImage, $start->stepsThatAre(StartStepStatus::Running), true);
    }
}
