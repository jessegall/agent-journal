<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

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
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  list<StartStep>  $steps  the steps that run now
     * @return StartCause
     */
    public function causeOf(string $actorId, string $inboxId, array $steps): StartCause
    {
        if ($this->isUnknownTo($actorId, $inboxId)) {
            return StartCause::First;
        }

        if (in_array(StartStep::BuildImage, $steps, true) && $this->isOnOldImage($actorId)) {
            return StartCause::Update;
        }

        return StartCause::Again;
    }

    /**
     * Whether the agent never read a message in the inbox and never ran.
     */
    private function isUnknownTo(string $actorId, string $inboxId): bool
    {
        $sessions = AgentSession::query()->forActorId($actorId)->select('id');

        return TurnDelivery::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->accepted()
            ->select('id')
            ->union($sessions)
            ->doesntExist();
    }

    /**
     * Whether the agent ran last on an image of its driver that has another version now.
     */
    private function isOnOldImage(string $actorId): bool
    {
        $driver = Agent::query()->forActorId($actorId)->firstOrFail()->driver;
        $session = AgentSession::query()->forActorId($actorId)->onDriver($driver)->option();
        $digest = $this->images->definition($this->providers->ofDriver($driver))->key;

        return $session
            ->flatMap(static fn (AgentSession $last): Option => $last->driver_image)
            ->filter(static fn (DriverImageData $image): bool => $image->providerDigest !== $digest)
            ->isDefined();
    }
}
