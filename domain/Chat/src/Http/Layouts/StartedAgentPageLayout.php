<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunStateEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Data\ChildScreenTabData;
use Closure;
use Domain\Chat\Data\StartedAgentCallData;
use Domain\Chat\Data\StartedAgentData;
use Domain\Chat\Data\StartedAgentNowData;
use Domain\Chat\Http\Pages\StartedAgentOverviewPage;
use Domain\Chat\Http\Pages\StartedAgentPage;
use Domain\Chat\Http\Requests\StartedAgentRequest;
use Domain\Chat\Http\Resolvers\StartedAgentCallResolver;
use Domain\Chat\Http\Resolvers\StartedAgentDataResolver;
use Domain\Chat\Support\StartedAgentHistoryReader;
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

    #[Hidden, FromContainer(StartedAgentHistoryReader::class)]
    public StartedAgentHistoryReader $history;

    #[Hidden, FromContainer(StartedAgentDataResolver::class)]
    public StartedAgentDataResolver $children;

    #[Hidden, FromContainer(StartedAgentRequest::class)]
    public StartedAgentRequest $childRequest;

    #[Hidden, FromContainer(StartedAgentCallResolver::class)]
    public StartedAgentCallResolver $openedCall;

    /**
     * The head of the child agent, kept current as its agent or its turn changes, and not at each of its steps.
     */
    #[Computed]
    public LiveProp|StartedAgentData $child {
        get => DataResolver::liveReadWithLateEvents($this->children->resolve(...), $this->headEvents(...));
    }

    /**
     * What the child agent does now, kept current at each of its steps; none once it is done.
     *
     * @var LiveProp|Option<StartedAgentNowData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.StartedAgentNowData::class.'>')]
    public LiveProp|Option $childNow {
        get => $this->liveOfChild($this->children->now(...));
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
     * The actor whose runs hold the work of the child agent, looked up once for the request.
     */
    private RecordReference $worker;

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
     * @param  Option<int>  $pauseMilliseconds  the least time between two reads
     * @return LiveProp
     */
    final protected function liveOfChild(
        Closure $read,
        array $furtherSignals = [],
        Option $pauseMilliseconds = new None(),
    ): LiveProp {
        return DataResolver::liveReadWithLateEvents($read, $this->eventsWith($furtherSignals, ...), $pauseMilliseconds);
    }

    /**
     * What changes the child agent, with the further event groups as they happen to it.
     *
     * @param  list<class-string>  $furtherSignals
     * @return list<string>
     */
    private function eventsWith(array $furtherSignals): array
    {
        $actor = RecordReference::toActor($this->childRequest->record()->actorId);

        return [
            ...$this->childEvents(),
            ...array_map(DataResolver::broadcastNameAt(?, $actor), $furtherSignals),
        ];
    }

    /**
     * A prop about what the child agent did with its tools, read again at each of their calls and file changes.
     */
    final protected function liveOfWork(Closure $read): LiveProp
    {
        return DataResolver::liveReadWithLateEvents($read, $this->workEvents(...));
    }

    /**
     * What changes the head of the child agent, which names the agent it works for as well.
     *
     * @return list<string>
     */
    private function headEvents(): array
    {
        $ofWorker = DataResolver::broadcastNamesAt([AgentEvent::class, DriverRunStateEvent::class], [$this->worker()]);

        return array_values(array_unique([...$this->standingEvents(), ...$ofWorker]));
    }

    /**
     * What changes what the child agent does or how it stands.
     *
     * @return list<string>
     */
    private function childEvents(): array
    {
        return [...$this->standingEvents(), ...$this->workEvents()];
    }

    /**
     * What changes how the child agent stands. One the driver started itself neither starts nor waits by itself: its
     * host does.
     *
     * @return list<string>
     */
    private function standingEvents(): array
    {
        $agent = $this->childRequest->record();
        $child = RecordReference::toActor($agent->actorId);

        $ofChild = $agent->isNative
            ? [AgentEvent::class]
            : [AgentEvent::class, AgentStartEvent::class, AgentWaitChangeEvent::class];

        return DataResolver::broadcastNamesAt($ofChild, [$child]);
    }

    /**
     * The calls of the tools the child agent uses, as they happen in the runs that hold them.
     *
     * @return list<string>
     */
    private function workEvents(): array
    {
        return $this->history->activityEventsOf($this->worker());
    }

    /**
     * The actor whose runs hold the work of the child agent.
     */
    private function worker(): RecordReference
    {
        return $this->worker ??= $this->history->workerOf($this->childRequest->record());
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
