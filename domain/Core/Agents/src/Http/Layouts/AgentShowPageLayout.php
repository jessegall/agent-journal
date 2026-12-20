<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Layouts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Attributes\Dialog;
use App\Http\Attributes\RecordReader;
use App\Http\Data\PageComponentData;
use App\Http\Data\RecordReaderData;
use App\Http\Dialogs\AgentFilesDialog;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\KeptValue;
use App\Http\Screens\Contracts\ChildScreenRegistry;
use App\Http\Screens\Data\PagePanelData;
use Domain\Core\Agents\Http\Requests\AgentRequest;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object of one agent beside the list, with the panels any domain adds to an agent as child screens; the agent
 * alone opens none.
 */
#[Dialog(AgentFilesDialog::class)]
abstract class AgentShowPageLayout extends AgentsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(AgentRequest::class)]
    public AgentRequest $request;

    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    #[KeptValue('agent')]
    #[RecordReader(AgentRequest::class)]
    public LiveProp|RecordReaderData $reader;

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
        return self::panelRecordReader();
    }

    /**
     * The panel beside the agent.
     */
    private function panelOf(): PagePanelData
    {
        return $this->childScreens->panelOf(
            AgentPanelPageLayout::class,
            'agent',
            __('agents.panel_of.label'),
            ['agent' => $this->request->recordId()],
            'agents.show',
            $this->openPanelPage(),
        );
    }
}
