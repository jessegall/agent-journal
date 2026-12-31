<?php

declare(strict_types=1);

namespace Domain\Skills\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\RecoverableJob;
use App\Engine\States\EventDelivery;
use App\Engine\Triggers\Contracts\ActorSource;
use App\Engine\Triggers\Dto\TriggerFacts;
use App\Engine\Triggers\TriggerRegistry;
use Domain\Core\Agents\AgentActorType;
use Domain\Skills\Events\SkillTriggersMatched;
use Domain\Skills\Words\WordSkillReader;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Asks the agents something happened to for the skills that wait for it.
 */
final readonly class MatchSkillTriggers implements RecoverableJob, ShouldQueue
{
    public function __construct(public BusMessage $event) {}

    /**
     * Delivers each agent one event with every skill the occurrence asks it for.
     */
    public function handle(
        TriggerRegistry $triggers,
        WordSkillReader $skills,
        AgentActorType $agents,
        EventDelivery $delivery,
    ): void {
        foreach ($triggers->keysOn($this->event::class) as $key) {
            foreach ($triggers->find($key) as $trigger) {
                if (! $trigger instanceof ActorSource) {
                    continue;
                }

                foreach ($trigger->factsFor($this->event) as $facts) {
                    self::deliver($facts, $key, $skills, $agents, $delivery);
                }
            }
        }
    }

    /**
     * Asks the actor of the facts for the skills, when it is an agent.
     */
    private static function deliver(
        TriggerFacts $facts,
        string $key,
        WordSkillReader $skills,
        AgentActorType $agents,
        EventDelivery $delivery,
    ): void {
        if (! $agents->includesId($facts->actorId)) {
            return;
        }

        $moments = $skills->momentsFor($key, $facts);

        if ($moments !== []) {
            $delivery->toActor($facts->actorId, new SkillTriggersMatched($facts->actorId, $moments));
        }
    }
}
