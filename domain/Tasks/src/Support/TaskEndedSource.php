<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\SourceOf;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventSource;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Models\Task;
use Override;

/**
 * A completion belongs to the chats that were linked when it happened and remain linked now.
 */
#[SourceOf(TaskEnded::class, hasWords: false)]
final readonly class TaskEndedSource implements EventSource
{
    public function __construct(private LinkReader $links, private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     *
     * @param  TaskEnded  $event
     */
    #[Override]
    public function routesOf(BusMessage $event): array
    {
        $hasOrigin = array_key_exists('origin', get_object_vars($event));

        if (! $hasOrigin || $event->status->isNot(TaskStatus::Completed)) {
            return [];
        }

        $subject = RecordReference::to(Task::class, $event->taskId);
        $current = $this->links->idsLinkedTo($subject, Inbox::class);
        $ids = array_values(array_intersect($event->inboxIds, $current));
        $routes = [];

        foreach ($this->inboxes->findManyById($ids) as $inbox) {
            $place = RecordReference::to(Inbox::class, $inbox->id);

            $routes[] = $event->origin->routeIn($place, $subject);
        }

        return $routes;
    }

    /**
     * @param  TaskEnded  $event
     */
    #[Override]
    public function routesFor(BusMessage $event, Actor $actor): array
    {
        $routes = [];

        foreach ($this->routesOf($event) as $route) {
            $place = RecordReference::fromText($route->place);
            $visible = InboxFilters::visibleTo($actor)->only($place->id);

            if ($this->inboxes->findFirst($visible)->isDefined()) {
                $routes[] = $route;
            }
        }

        return $routes;
    }

    /**
     * Whether the task still exists and is linked to this chat.
     */
    public function reaches(RecordReference $place, RecordReference $subject): bool
    {
        return $place->isOf(Inbox::class)
            && $subject->isOf(Task::class)
            && Task::findById($subject->id)->isDefined()
            && $this->links->isLinked($subject, $place);
    }
}
