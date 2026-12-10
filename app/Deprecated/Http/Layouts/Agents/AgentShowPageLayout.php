<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\Agents;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\Agents\Data\AgentHeaderData;
use App\Deprecated\Http\Pages\Agents\Data\AgentSheetData;
use App\Deprecated\Http\Pages\Agents\Resolvers\AgentActionsDataResolver;
use App\Deprecated\Http\Pages\Agents\Resolvers\AgentHeaderDataResolver;
use App\Deprecated\Http\Pages\Agents\Resolvers\AgentLiveSessionIdDataResolver;
use App\Deprecated\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Deprecated\Http\Pages\ChildPages\Contracts\TabPageProvider;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionSetData;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use App\Deprecated\Http\Requests\Agents\AgentsRequest;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use App\Deprecated\Http\Layouts\Agents\AgentsPageLayout;

/**
 * One agent beside the Agents list: its header and its tabs, each tab a page of its own that extends this one and fills
 * the slot below the tabs. Any domain or plugin adds a tab with registerChild().
 *
 * @deprecated
 */
abstract class AgentShowPageLayout extends AgentsPageLayout implements ChildPage, TabPageProvider
{
    /**
     * The agent the page is about: its header and tabs, loaded once and kept while its pages change.
     */
    #[DataResolver(AgentHeaderDataResolver::class)]
    public ClosureLazy|AgentHeaderData $agent;

    /**
     * The id of the agent's newest running session; none when it runs none.
     */
    #[DataResolver(AgentLiveSessionIdDataResolver::class)]
    public ClosureLazy|string|null $liveSessionId;

    /**
     * The actions the agent's page offers beside its header.
     */
    #[DataResolver(AgentActionsDataResolver::class)]
    public ClosureLazy|PageActionSetData $actions;

    #[Hidden, FromContainer(AgentsRequest::class)]
    public AgentsRequest $request;

    /**
     * The key of the tab this page is.
     */
    #[Computed]
    public string $tab {
        get => $this->tab ??= static::key();
    }

    /**
     * The component drawn below the tabs.
     */
    #[Computed]
    public ClosureLazy|PageComponentData $tabComponent {
        get => Lazy::closure(fn () => $this->tabComponent());
    }

    /**
     * The sheet open beside the agent; none on a page without one, so a visit from a sheet to a tab closes it.
     */
    #[Computed]
    public ClosureLazy|AgentSheetData|null $sheet {
        get => Lazy::closure(fn () => null);
    }

    /**
     * The component this tab draws below the tabs.
     */
    abstract protected function tabComponent(): PageComponentData;

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/agents/partials/AgentShow');
    }

    protected function selectedKey(): string
    {
        return $this->request->targetId();
    }
}
