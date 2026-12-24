<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;

/**
 * Reads which tasks a message to an agent names, so the journal hands out those before any other.
 */
final readonly class NamedTaskReader
{
    /**
     * How many of the newest messages of the agent are looked at for one that names tasks.
     */
    private const int MESSAGES_READ = 10;

    /**
     * A task in a text, by its id as task:01J... or by its number after the word task.
     */
    private const string NAMED_TASK = '/\btask(?::|\s+#?)(?<name>[0-9a-hjkmnp-tv-z]{26}|\d{1,9})\b/i';

    public function __construct(private InboxesApi $inboxes, private ActorResolver $actors) {}

    /**
     * The open tasks that the newest message naming any gave the agent, in the order it names them.
     *
     * @param  string  $actorId
     * @return list<Task>
     */
    public function openTasksNamedTo(string $actorId): array
    {
        $names = $this->namesGivenTo($actorId);

        if ($names === []) {
            return [];
        }

        $tasks = Task::query()->namedByAny($names)->withStatuses(TaskStatus::Open)->get()->all();

        usort(
            $tasks,
            static fn (
                Task $one,
                Task $other,
            ): int => self::positionOf($one, $names) <=> self::positionOf($other, $names),
        );

        return $tasks;
    }

    /**
     * The ids and numbers of the tasks in the newest message to the agent that names any, in their order.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function namesGivenTo(string $actorId): array
    {
        $agent = $this->actors->actorOf($actorId);
        $filters = MessageFilters::acrossInboxes()->forActor($agent)->last(self::MESSAGES_READ);

        $received = $this->inboxes->findMessages($filters)
            ->reject(static fn (MessageContract $message): bool => $message->actorId === $actorId)
            ->reverse();

        foreach ($received as $message) {
            preg_match_all(self::NAMED_TASK, $message->body, $found);

            if ($found['name'] !== []) {
                return array_map(strtolower(...), $found['name']);
            }
        }

        return [];
    }

    /**
     * The position of the task among the names.
     *
     * @param  Task  $task
     * @param  list<string>  $names
     * @return int
     */
    private static function positionOf(Task $task, array $names): int
    {
        return (int) array_find_key(
            $names,
            static fn (string $name): bool => $name === $task->id || $name === (string) $task->number,
        );
    }
}
