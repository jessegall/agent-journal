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
use Domain\Chat\Data\ChatSubagentData;
use Domain\Chat\Data\SubagentCallData;
use Domain\Chat\Http\Pages\ChatSubagentOverviewPage;
use Domain\Chat\Http\Pages\ChatSubagentPage;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Http\Resolvers\ChatSubagentDataResolver;
use Domain\Chat\Http\Resolvers\SubagentCallResolver;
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
 * The open subagent: its head and the links to its tabs, which stay while the viewer goes from tab to tab. Each tab page
 * adds only its own data.
 */
abstract class ChatSubagentPageLayout extends ChatPanelPageLayout
{
    /**
     * The route value that names the chat.
     */
    private const string INBOX = 'inbox';

    /**
     * The route value that names the subagent.
     */
    private const string RECORD = 'record';

    /**
     * The event groups that change what the open subagent does or how it stands.
     */
    private const array SUBAGENT_EVENTS = [
        AgentEvent::class,
        AgentStartEvent::class,
        AgentWaitChangeEvent::class,
        DriverRunEvent::class,
    ];

    /** @var list<string> */
    private array $runEvents;

    #[Hidden, FromContainer(AgentsApi::class)]
    public AgentsApi $agents;

    #[Hidden, FromContainer(ChatSubagentDataResolver::class)]
    public ChatSubagentDataResolver $subagents;

    #[Hidden, FromContainer(ChatSubagentRequest::class)]
    public ChatSubagentRequest $subagentRequest;

    #[Hidden, FromContainer(SubagentCallResolver::class)]
    public SubagentCallResolver $openedCall;

    /**
     * The head of the subagent, kept current as its agent's status changes.
     */
    #[Computed]
    public LiveProp|ChatSubagentData $subagent {
        get => $this->liveOfSubagent($this->subagents->resolve(...));
    }

    /**
     * The links to the subagent's child pages.
     *
     * @var ClosureLazy|list<ChildScreenTabData>
     */
    #[Computed, DataCollectionOf(ChildScreenTabData::class)]
    #[TypeScriptType('list<'.ChildScreenTabData::class.'>')]
    public ClosureLazy|array $subagentTabs {
        get => Lazy::closure($this->subagentTabLinks(...));
    }

    /**
     * The subagent tab open at this address.
     */
    #[Computed]
    public ClosureLazy|string $subagentTab {
        get => Lazy::closure(fn (): string => ChildScreen::of($this->tabPage())->key);
    }

    /**
     * What the opened line of the subagent's work stands for, on any tab that shows its work.
     *
     * @var OptionalProp|list<SubagentCallData>
     */
    #[Computed, DataCollectionOf(SubagentCallData::class)]
    public OptionalProp|array $subagentCalls {
        get => Inertia::optional($this->openedCall->resolve(...));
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

    /**
     * A prop about the subagent, read again whenever what it does changes, or one of the further event groups as it happens
     * to the subagent.
     *
     * @param  Closure  $read
     * @param  list<class-string>  $furtherSignals
     * @return LiveProp
     */
    final protected function liveOfSubagent(Closure $read, array $furtherSignals = []): LiveProp
    {
        return DataResolver::liveReadOfNamedEvents($read, function () use ($furtherSignals): array {
            $actor = new RecordReference('actor', $this->subagentRequest->record()->actorId);

            return [
                ...($this->runEvents ??= $this->subagentEvents()),
                ...array_map(DataResolver::broadcastNameAt(?, $actor), $furtherSignals),
            ];
        });
    }

    /**
     * The selected subagent's runs, including its host for runs recorded by the driver.
     *
     * @return list<string>
     */
    private function subagentEvents(): array
    {
        $agent = $this->subagentRequest->record();
        $actorIds = [$agent->actorId];

        if ($agent->isNative) {
            $host = $agent->parentId->flatMap($this->agents->findById(...));

            foreach ($host as $parent) {
                $actorIds[] = $parent->actorId;
            }
        }

        $actors = array_map(static fn (string $id): RecordReference => new RecordReference('actor', $id), $actorIds);

        return DataResolver::broadcastNamesAt(self::SUBAGENT_EVENTS, $actors);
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
    private function subagentTabLinks(): array
    {
        return $this->childScreens->tabsOf(ChatSubagentTabPageLayout::class, [
            self::INBOX => (string) $this->subagentRequest->route(self::INBOX),
            self::RECORD => $this->subagentRequest->recordId(),
        ]);
    }
}
