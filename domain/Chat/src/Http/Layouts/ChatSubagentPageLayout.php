<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Data\ChildScreenTabData;
use Domain\Chat\Data\ChatSubagentData;
use Domain\Chat\Http\Pages\ChatSubagentOverviewPage;
use Domain\Chat\Http\Pages\ChatSubagentPage;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Http\Resolvers\ChatSubagentDataResolver;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The open subagent with its reader and the child pages that make up its tabs.
 */
abstract class ChatSubagentPageLayout extends ChatPanelPageLayout
{
    #[Hidden, FromContainer(ChatSubagentDataResolver::class)]
    public ChatSubagentDataResolver $subagents;

    #[Hidden, FromContainer(ChatSubagentRequest::class)]
    public ChatSubagentRequest $subagentRequest;

    /**
     * The subagent, kept current as its agent status and work change.
     */
    #[Computed]
    public LiveProp|ChatSubagentData $subagent {
        get => DataResolver::liveReadOf($this->subagents->resolve(...), [
            DriverRunEvent::class,
            MessageEvent::class,
            AgentEvent::class,
            AgentWaitEvent::class,
            ...$this->subagents->reloadSignals(),
        ]);
    }

    /**
     * The links to the subagent's child pages.
     *
     * @var list<ChildScreenTabData>
     */
    #[Computed, DataCollectionOf(ChildScreenTabData::class)]
    public array $subagentTabs {
        get => $this->tabs();
    }

    /**
     * The subagent tab open at this address.
     */
    #[Computed]
    public string $subagentTab {
        get => ChildScreen::of($this->tabPage())->key;
    }

    /**
     * The tab's page, with the overview shown at the subagent's own address.
     *
     * @return class-string<ChatSubagentTabPageLayout>
     */
    protected function tabPage(): string
    {
        return ChatSubagentOverviewPage::class;
    }

    /** {@inheritDoc} */
    #[Override]
    final protected function openPanelPage(): Option
    {
        return new Some(ChatSubagentPage::class);
    }

    /**
     * The visible tabs with their addresses for this subagent.
     *
     * @return list<ChildScreenTabData>
     */
    private function tabs(): array
    {
        $parameters = [
            'inbox' => (string) $this->subagentRequest->route('inbox'),
            'record' => $this->subagentRequest->recordId(),
        ];

        return $this->childScreens->tabsOf(ChatSubagentTabPageLayout::class, $parameters);
    }
}
