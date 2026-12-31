<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Waits;

use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\QueryLimit;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Support\TaskUserNeeds;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support;

/**
 * Loads what tasks wait for, each wait with whether a user has to act before it can be met.
 */
final readonly class TaskWaitLoader
{
    public function __construct(
        private TaskUserNeeds $needs,
        private InboxesApi $inboxes,
        private UserReader $users,
    ) {}

    /**
     * Gives each of the tasks its waits, read together.
     *
     * @param  Collection<int, Task>  $tasks
     */
    public function load(Collection $tasks): void
    {
        foreach ($tasks->chunk(intdiv(QueryLimit::RECORD_LIMIT, BlockTaskData::WAITS_LIMIT)) as $part) {
            $part->load(['waits' => static fn ($waits) => $waits->oldest('id')]);

            $this->markAsking($part->flatMap(static fn (Task $task): Support\Collection => $task->unmetWaits()));
        }
    }

    /**
     * Marks those of the unmet waits that ask for a user.
     *
     * @param  Support\Collection<int, TaskWait>  $waits
     */
    private function markAsking(Support\Collection $waits): void
    {
        if ($waits->isEmpty()) {
            return;
        }

        $asking = array_flip([
            ...$this->needs->askingAmong($waits->pluck('id')->values()->all()),
            ...$this->messagesForAUser($waits),
        ]);

        foreach ($waits as $wait) {
            if (isset($asking[$wait->id])) {
                $wait->showUserNeed();
            }
        }
    }

    /**
     * The waits for an answer to a message an agent wrote in a chat with a user.
     *
     * @param  Support\Collection<int, TaskWait>  $waits
     * @return list<string>
     */
    private function messagesForAUser(Support\Collection $waits): array
    {
        $messages = $waits->where('type', 'message');

        if ($messages->isEmpty()) {
            return [];
        }

        $inboxIds = $messages->flatMap(static fn (TaskWait $wait): array => [...$wait->inbox_id])->unique();
        $chats = $this->inboxes->findMany(InboxFilters::all()->only($inboxIds->values()->all())->withUsers());
        $userIds = $this->users->ids();

        return $messages
            ->filter(static fn (TaskWait $wait): bool => ! in_array($wait->actor_id, $userIds, true)
                && $wait->inbox_id->filter($chats->has(...))->isDefined())
            ->pluck('id')
            ->values()
            ->all();
    }
}
