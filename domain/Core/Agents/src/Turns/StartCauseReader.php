<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\AgentSession;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\TurnDelivery;

/**
 * Reads why an agent has to start.
 */
final readonly class StartCauseReader
{
    public function __construct(private AccountProviderRegistry $providers, private ProviderImageDescriber $images) {}

    /**
     * The first time an agent starts for the inbox when it never read a message there and never ran, an update when the
     * image it ran on last is one of an earlier version, and else just again.
     *
     * @param  Actor  $agent
     * @param  string  $inboxId
     * @param  list<StartStep>  $steps  the steps that run now
     * @return StartCause
     */
    public function causeOf(Actor $agent, string $inboxId, array $steps): StartCause
    {
        $hasRead = TurnDelivery::query()->forActor($agent)->inInbox($inboxId)->accepted()->exists();

        if (! $hasRead && AgentSession::query()->forActor($agent)->doesntExist()) {
            return StartCause::First;
        }

        if (in_array(StartStep::BuildImage, $steps, true) && $this->isOnOldImage($agent)) {
            return StartCause::Update;
        }

        return StartCause::Again;
    }

    /**
     * Whether the agent ran last on an image of its driver that has another version now.
     */
    private function isOnOldImage(Actor $agent): bool
    {
        $driver = Agent::query()->forActorId($agent->actorId())->firstOrFail()->driver;
        $session = AgentSession::query()->forActor($agent)->onDriver($driver)->option();
        $digest = $this->images->definition($this->providers->ofDriver($driver))->key;

        return $session
            ->flatMap(static fn (AgentSession $last): Option => $last->driver_image)
            ->filter(static fn (DriverImageData $image): bool => $image->providerDigest !== $digest)
            ->isDefined();
    }
}
