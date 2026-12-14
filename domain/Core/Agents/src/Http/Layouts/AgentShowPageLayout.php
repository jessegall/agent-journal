<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Layouts;

use App\Http\Attributes\RecordReader;
use App\Http\Data\PageComponentData;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\Data\PagePanelData;
use Domain\Core\Agents\Http\Requests\AgentRequest;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object of one agent beside the list, with the panels any domain adds to an agent as child screens; the agent
 * alone opens none.
 */
abstract class AgentShowPageLayout extends AgentsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(AgentRequest::class)]
    public AgentRequest $request;

    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    #[RecordReader(AgentRequest::class)]
    public ClosureLazy|RecordReaderData $reader;

    /**
     * The panel beside the agent, with the child screens of an agent as its tabs.
     */
    #[Computed]
    public ClosureLazy|PagePanelData $panel {
        get => Lazy::closure($this->panelOf(...));
    }

    /**
     * The panel the page has open; none for the agent alone.
     *
     * @return Option<class-string<AgentPanelPageLayout>>
     */
    protected function openPanelPage(): Option
    {
        return None::create();
    }

    /**
     * The agent's reader with its panel beside it.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    final protected function slotComponent(): Option
    {
        return new Some(PageComponentData::ofPage(self::class, 'components/reader/AgentReader'));
    }

    /**
     * The panel beside the agent.
     */
    private function panelOf(): PagePanelData
    {
        $open = $this->openPanelPage();
        $parameters = ['agent' => $this->request->recordId()];

        $tabs = $this->childScreens->tabsOf(AgentPanelPageLayout::class, $parameters);
        $closeHref = route('agents.show', $parameters);

        return PagePanelData::ofChildScreens('agent', __('agents.panel_of.label'), $tabs, $open, $closeHref);
    }
}
