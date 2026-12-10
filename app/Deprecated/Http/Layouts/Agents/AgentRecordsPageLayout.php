<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\Agents;

use App\Agents\Contracts\AgentRecordList;
use App\Agents\Data\AgentItemPageData;
use App\Agents\Data\AgentRecordListData;
use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\ChildPages\ChildPageRegistry;
use App\Deprecated\Http\Pages\Agents\Resolvers\AgentRecordsDataResolver;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use Inertia\ScrollProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use App\Deprecated\Http\Layouts\Agents\AgentShowPageLayout;

/**
 * A tab of an agent's page that a domain adds for one of its record lists, such as its tasks or its inboxes: the records
 * are read a page at a time as the tab scrolls.
 *
 * @deprecated
 */
abstract class AgentRecordsPageLayout extends AgentShowPageLayout
{
    #[Hidden, FromContainer(ChildPageRegistry::class)]
    public ChildPageRegistry $childRegistry;

    /**
     * The tab's list, with how many records the agent has in it.
     */
    #[Computed]
    public ClosureLazy|AgentRecordListData $list {
        get => Lazy::closure(fn () => AgentRecordListData::ofAgent($this->childRegistry->recordListOf(static::class), $this->request->targetId()));
    }

    /**
     * The page of the tab's list the request asks for, searched for its words; the first page of every record when it
     * names none. Inertia's infinite scroll adds each next page to its items, and a search starts the list over.
     *
     * @var ScrollProp<mixed>|AgentItemPageData
     */
    #[DataResolver(AgentRecordsDataResolver::class, scrollIdentity: 'key')]
    public ScrollProp|AgentItemPageData $records;

    /** @return class-string<AgentRecordList> */
    abstract public static function recordListType(): string;

    public static function countFor(string $targetId): Optional
    {
        return Optional::create();
    }

    protected function tabComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/agents/partials/AgentRecordTab');
    }
}
