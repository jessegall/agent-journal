<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\CauseReader;
use App\Engine\Domains\Ids;
use App\Engine\Records\RecordReference;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\TriggerConditionFactory;
use Closure;
use Domain\Automation\Commands\RunAutomation\RunAutomationCommand;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Data\OccurrenceData;
use Domain\Automation\Models\Automation;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * The automations that wait for something that happens to an agent of their chat.
 */
final readonly class MomentAutomations
{
    public function __construct(
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private ActorOriginReader $origins,
        private CauseReader $causes,
        private TriggerConditionFactory $conditions,
    ) {}

    /**
     * The runs to start for what happened to the agent: one for each automation in one of its chats that waits for one
     * of the keys and whose condition is met. Nothing for someone of another journal.
     *
     * @param  string  $actorId
     * @param  array<string, Closure(TriggerConditionData): bool>  $isMetByKey  whether a condition of the key is met
     * @param  string  $occurrenceKey  the same however often the occurrence is read
     * @return list<RunAutomationCommand>
     */
    public function commandsFor(string $actorId, array $isMetByKey, string $occurrenceKey): array
    {
        if ($isMetByKey === [] || $this->origins->originsOf([$actorId]) !== []) {
            return [];
        }

        $actor = $this->actors->actorOf($actorId);

        $places = array_map(
            static fn (string $id): string => RecordReference::to(Inbox::class, $id)->toText(),
            $this->inboxes->findMany(InboxFilters::forActor($actor), new Ids()),
        );

        if ($places === []) {
            return [];
        }

        $met = [];
        $waiting = Automation::query()->waitingForMoments($places, array_keys($isMetByKey));

        foreach ($waiting->lazyById(100) as $automation) {
            $isMetByAutomation = $automation->trigger->event()
                ->filter(fn (EventTriggerData $event): bool => $isMetByKey[$event->key](
                    $this->conditions->saved($event->row()),
                ))
                ->isDefined();

            if ($isMetByAutomation) {
                $met[] = $automation;
            }
        }

        if ($met === []) {
            return [];
        }

        $chain = $this->causes->causeOf($actor);

        return array_map(static fn (Automation $automation): RunAutomationCommand => new RunAutomationCommand(
            $automation->id,
            OccurrenceData::ofMoment($occurrenceKey, $automation->version, $chain),
        ), $met);
    }
}
