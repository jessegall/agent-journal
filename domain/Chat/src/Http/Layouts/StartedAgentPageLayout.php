<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Data\ChildScreenTabData;
use Closure;
use Domain\Chat\Data\StartedAgentCallData;
use Domain\Chat\Data\StartedAgentData;
use Domain\Chat\Http\Pages\StartedAgentOverviewPage;
use Domain\Chat\Http\Pages\StartedAgentPage;
use Domain\Chat\Http\Requests\StartedAgentRequest;
use Domain\Chat\Http\Resolvers\StartedAgentCallResolver;
use Domain\Chat\Http\Resolvers\StartedAgentDataResolver;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AgentWaitChangeEvent;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentStartEvent;
use Inertia\Inertia;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * The open child agent: its head and the links to its tabs, which stay while the viewer goes from tab to tab. Each tab
 * page adds only its own data.
 */
abstract class StartedAgentPageLayout extends ChatPanelPageLayout
{
    /**
     * The route value that names the chat.
     */
    private const string INBOX = 'inbox';

    /**
     * The route value that names the child agent.
     */
    private const string RECORD = 'record';

    /**
     * The event groups that change what the open child agent does or how it stands.
     */
    private const array CHILD_EVENTS = [
        AgentEvent::class,
        AgentStartEvent::class,
        AgentWaitChangeEvent::class,
        DriverRunEvent::class,
    ];

    #[Hidden, FromContainer(AgentsApi::class)]
    public AgentsApi $agents;

    #[Hidden, FromContainer(StartedAgentDataResolver::class)]
    public StartedAgentDataResolver $children;

    #[Hidden, FromContainer(StartedAgentRequest::class)]
    public StartedAgentRequest $childRequest;

    #[Hidden, FromContainer(StartedAgentCallResolver::class)]
    public StartedAgentCallResolver $openedCall;

    /**
     * The head of the child agent, kept current as its agent's status changes.
     */
    #[Computed]
    public LiveProp|StartedAgentData $child {
        get => $this->liveOfChild($this->children->resolve(...));
    }

    /**
     * The links to the child agent's child pages.
     *
     * @var ClosureLazy|list<ChildScreenTabData>
     */
    #[Computed, DataCollectionOf(ChildScreenTabData::class)]
    #[TypeScriptType('list<'.ChildScreenTabData::class.'>')]
    public ClosureLazy|array $childTabs {
        get => Lazy::closure($this->childTabLinks(...));
    }

    /**
     * The child agent tab open at this address.
     */
    #[Computed]
    public ClosureLazy|string $childTab {
        get => Lazy::closure(fn (): string => ChildScreen::of($this->tabPage())->key);
    }

    /**
     * What the opened line of the child agent's work stands for, on any tab that shows its work.
     *
     * @var OptionalProp|list<StartedAgentCallData>
     */
    #[Computed, DataCollectionOf(StartedAgentCallData::class)]
    public OptionalProp|array $childCalls {
        get => Inertia::optional($this->openedCall->resolve(...));
    }

    /**
     * @var list<string>
     */
    private array $runEvents;

    /**
     * The tab's page, with the overview shown at the child agent's own address.
     *
     * @return class-string<StartedAgentTabPageLayout>
     */
    protected function tabPage(): string
    {
        return StartedAgentOverviewPage::class;
    }

    /**
     * A prop about the child agent, read again whenever what it does changes, or one of the further event groups as it
     * happens to the child agent.
     *
     * @param  Closure  $read
     * @param  list<class-string>  $furtherSignals
     * @return LiveProp
     */
    final protected function liveOfChild(Closure $read, array $furtherSignals = []): LiveProp
    {
        return DataResolver::liveReadOfNamedEvents($read, function () use ($furtherSignals): array {
            $actor = RecordReference::toActor($this->childRequest->record()->actorId);

            return [
                ...($this->runEvents ??= $this->childEvents()),
                ...array_map(DataResolver::broadcastNameAt(?, $actor), $furtherSignals),
            ];
        });
    }

    /**
     * The selected child agent's runs, including its host for runs recorded by the driver.
     *
     * @return list<string>
     */
    private function childEvents(): array
    {
        $agent = $this->childRequest->record();
        $actorIds = [$agent->actorId];

        if ($agent->isNative) {
            $host = $agent->parentId->flatMap($this->agents->findById(...));

            foreach ($host as $parent) {
                $actorIds[] = $parent->actorId;
            }
        }

        $actors = array_map(RecordReference::toActor(...), $actorIds);

        return DataResolver::broadcastNamesAt(self::CHILD_EVENTS, $actors);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function openPanelPage(): Option
    {
        return new Some(StartedAgentPage::class);
    }

    /**
     * The visible tabs with their addresses for this child agent.
     *
     * @return list<ChildScreenTabData>
     */
    private function childTabLinks(): array
    {
        return $this->childScreens->tabsOf(StartedAgentTabPageLayout::class, [
            self::INBOX => (string) $this->childRequest->route(self::INBOX),
            self::RECORD => $this->childRequest->recordId(),
        ]);
    }
}
