<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Support;

use App\Actors\ActorReference;
use App\Agents\Contracts\AgentRecordList;
use App\Agents\Data\AgentItemPageData;
use App\Agents\Models\Agent;
use App\Http\Enums\PageData;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Support\Assign\AssigneeIdentity;
use App\Support\NumberedPage;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Dtos\TaskListSelection;
use Domain\Tasks\Support\TaskSource;

/**
 * The tasks an agent holds, as the Tasks tab of its page lists them.
 *
 * @deprecated
 */
final readonly class AgentTasksList implements AgentRecordList
{
    public const string KEY = 'tasks';

    public const string LABEL = 'Tasks';

    public function __construct(private TaskSource $tasks) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function changeEvent(): string
    {
        return PageData::TasksList->eventName();
    }

    public function label(): string
    {
        return self::LABEL;
    }

    public function emptyNotice(): string
    {
        return 'No tasks';
    }

    public function countOf(string $agentId): int
    {
        $firstOne = new NumberedPage(1, 1);
        $filters = new TaskListSelection(page: $firstOne);

        return $this->tasks->assignedTo($this->holderOf($agentId), $filters)->total;
    }

    public function pageOf(string $agentId, string $search, NumberedPage $page): AgentItemPageData
    {
        $filters = new TaskListSelection(search: $search, page: $page);
        $held = $this->tasks->assignedTo($this->holderOf($agentId), $filters);
        $items = array_map($this->itemOf(...), $held->cards);

        return AgentItemPageData::from(['items' => $items, 'total' => $held->total]);
    }

    private function holderOf(string $agentId): AssigneeIdentity
    {
        $agent = ActorReference::ofClass(Agent::class, $agentId);

        return AssigneeIdentity::ofActorReference($agent);
    }

    private function itemOf(TaskCard $card): ListPageItemData
    {
        $href = route('tasks.task', ['task' => $card->number], false);

        return new ListPageItemData(
            key: (string) $card->number,
            label: "Task {$card->number} · {$card->title}",
            line: $card->status->standingWord(),
            href: $href,
            icon: Icon::Tasks,
        );
    }
}
