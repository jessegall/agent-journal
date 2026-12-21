<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\Events\DriverImageBuildFailed;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;

/**
 * Has each start that waits for the image of a provider fail once its build did.
 */
final readonly class FailStartsOfUnbuiltImage
{
    public function __construct(
        private InboxTurnRunner $runner,
        private AccountProviderRegistry $providers,
        private ActorResolver $actors,
        private InboxesApi $inboxes,
        private CurrentActor $current,
    ) {}

    /**
     * Keeps the messages of each of those agents waiting for Resume, with what the build printed.
     */
    public function handle(DriverImageBuildFailed $failed): void
    {
        foreach (AgentStart::query()->withStatus(AgentStartStatus::Running)->get() as $start) {
            if ($this->waitsFor($failed->providerKey, $start)) {
                $failure = StartFailureData::ofBuild($failed->output);

                $this->current->actingAs($start->actor_id, fn () => $this->fail($start, $failure));
            }
        }
    }

    /**
     * Has the start fail, with the messages it was for kept.
     */
    private function fail(AgentStart $start, StartFailureData $failure): void
    {
        $agent = $this->actors->actorOf($start->actor_id);
        $filters = MessageFilters::inInbox($start->inbox_id)->waitingFor($agent);
        $waitingIds = $this->inboxes->messageHeaders($filters)->keys()->values()->all();

        $this->runner->keepWaiting($start->actor_id, $start->inbox_id, $waitingIds, $failure);
    }

    /**
     * Whether the start waits for the image of the provider.
     */
    private function waitsFor(string $providerKey, AgentStart $start): bool
    {
        $agent = Agent::query()->forActorId($start->actor_id)->firstOrFail();
        $isOfProvider = $this->providers->ofDriver($agent->driver)->key() === $providerKey;

        return $isOfProvider && in_array(StartStep::BuildImage, $start->stepsThatAre(StartStepStatus::Running), true);
    }
}
