<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Layouts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Projects\Models\ScratchVolume;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\DeletionData;
use App\Http\Data\PageComponentData;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\KeptValue;
use App\Http\Screens\Contracts\ChildScreenRegistry;
use App\Http\Screens\Data\PagePanelData;
use App\Http\Support\AgentFilesDialog;
use Domain\Core\Agents\Http\Requests\AgentRequest;
use Domain\Core\Agents\Http\Resolvers\AgentFilesDeletionResolver;
use Inertia\LiveProp;
use Inertia\OptionalProp;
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
     * What would be lost with the agent's own files, read only when their Delete opens.
     */
    #[DataResolver(AgentFilesDeletionResolver::class)]
    public OptionalProp|DeletionData $deletion;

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
     * The dialogs of every agents page, and the one that deletes the agent's own files when it has a folder for them.
     */
    #[Override]
    final protected function dialogs(): array
    {
        $agent = $this->request->record();
        $scratch = ScratchVolume::query()->forActorId($agent->actor_id)->option();

        $dialogs = parent::dialogs();

        foreach ($scratch as $volume) {
            $dialogs[] = AgentFilesDialog::of($volume->id);
        }

        return $dialogs;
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
