<?php

declare(strict_types=1);

namespace App\Http\Layouts\Agents;

use App\Agents\Contracts\AgentRecordList;
use App\Agents\Data\AgentRecordListData;
use App\Agents\Data\AgentRecordPageData;
use App\Http\Pages\ListPage\Data\PageComponentData;
use App\Http\Requests\Agents\AgentsRequest;
use Illuminate\Container\Container;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A tab of an agent's page that a domain adds for one of its record lists, such as its tasks or its inboxes: the rows
 * are read a page at a time as the tab scrolls.
 */
abstract class AgentRecordsPageLayout extends AgentShowPageLayout
{
    #[Hidden, FromContainer(AgentsRequest::class)]
    public AgentsRequest $request;

    /**
     * The tab's list, with how many records the agent has in it.
     */
    #[Computed]
    public AgentRecordListData $list {
        get => $this->list ??= AgentRecordListData::ofAgent(static::recordList(), $this->target->id);
    }

    /**
     * The page of the tab's list the address asks for, searched for its words; the first page of every record when it
     * names none. Searching or reading on reloads only this.
     */
    #[Computed]
    public AgentRecordPageData $records {
        get => $this->records ??= $this->recordPage();
    }

    /**
     * The domain's record list the tab shows.
     */
    abstract protected static function recordList(): AgentRecordList;

    public static function key(): string
    {
        return static::recordList()->key();
    }

    public static function label(): string
    {
        return static::recordList()->label();
    }

    public static function countFor(string $targetId): int
    {
        return static::recordList()->countOf($targetId);
    }

    /**
     * Makes the domain's record list from the container.
     *
     * @param  class-string<AgentRecordList>  $list
     */
    protected static function listOf(string $list): AgentRecordList
    {
        return Container::getInstance()->make($list);
    }

    protected function tabComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/agents/partials/AgentRecordTab');
    }

    private function recordPage(): AgentRecordPageData
    {
        $search = $this->request->searchWords();

        return static::recordList()->pageOf($this->target->id, $search, $this->request->recordPage());
    }
}
