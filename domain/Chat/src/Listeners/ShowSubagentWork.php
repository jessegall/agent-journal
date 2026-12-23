<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\ChoosesItsGroups;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use Domain\Chat\Events\SubagentWorkChanged;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Refreshes the progress and badges in the chats that show a subagent working on its assignment.
 */
#[DisplayOnly]
final readonly class ShowSubagentWork
{
    public function __construct(private AgentsApi $agents, private Dispatcher $events) {}

    /**
     * Signals the chats of the subagent and its ancestors when a displayed run fact changes.
     */
    public function handle(DriverRunShownEvent $event): void
    {
        if ($event instanceof ChoosesItsGroups && ! $event->isInGroup(DriverRunShownEvent::class)) {
            return;
        }

        foreach (InboxSubject::inboxIdOf($event->subject) as $inboxId) {
            $assignments = $this->agents->findMany(AgentFilters::givenWorkIn($inboxId));
            $child = $assignments->firstWhere('actorId', $event->actorId);

            if ($child instanceof AgentContract) {
                $this->showWorkOf($child);
            }
        }
    }

    /**
     * Signals each originating chat once, including those that show indirect descendants.
     */
    private function showWorkOf(AgentContract $child): void
    {
        $parents = $this->agents->findMany(AgentFilters::above($child->actorId));
        $subjects = [];

        foreach ([$child, ...$parents->values()] as $agent) {
            foreach ($agent->originSubject->flatMap(InboxSubject::inboxIdOf(...)) as $inboxId) {
                $subjects[$inboxId] = true;
            }
        }

        foreach (array_keys($subjects) as $inboxId) {
            $this->events->dispatch(new SubagentWorkChanged($inboxId));
        }
    }
}
