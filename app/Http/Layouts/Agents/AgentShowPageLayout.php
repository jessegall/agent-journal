<?php

declare(strict_types=1);

namespace App\Http\Layouts\Agents;

use App\Http\Pages\Agents\Data\AgentPageTargetData;
use App\Http\Pages\Agents\Data\AgentSheetData;
use App\Http\Pages\Agents\Resolvers\AgentPageTargetResolver;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Http\Pages\ChildPages\Contracts\TabPageProvider;
use App\Http\Pages\ChildPages\ProvidesChildPages;
use App\Http\Pages\ListPage\Data\PageComponentData;
use App\Http\Requests\Agents\AgentsRequest;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * One agent beside the Agents list: its header and its tabs, each tab a page of its own that extends this one and fills
 * the slot below the tabs. Any domain or plugin adds a tab with registerChild().
 */
abstract class AgentShowPageLayout extends AgentsPageLayout implements ChildPage, TabPageProvider
{
    use ProvidesChildPages;

    /**
     * The agent the page is about: its header, actions and tabs, loaded once and kept while its pages change.
     */
    #[Resolver(AgentPageTargetResolver::class)]
    public ClosureLazy|AgentPageTargetData $target;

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
