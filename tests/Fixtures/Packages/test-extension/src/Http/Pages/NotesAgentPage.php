<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Pages;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\Contracts\WaitingRecordReader;
use App\Engine\Records\WaitingRecordFilters;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Domain\Chat\Contracts\AgentWorkReader;
use Domain\Chat\Data\StartedAgentActivityData;
use Domain\Chat\Data\StartedAgentCallData;
use Domain\Chat\Data\TalkMessageData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\TestExtension\Http\Requests\NotesAgentRequest;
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
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * What one agent did and wrote, live; empty for a viewer who may not read the agent.
 */
#[TypeScript]
#[PageRequest(NotesAgentRequest::class)]
#[Route('/test-notes/agents/{agent}', 'test-notes.agent')]
final class NotesAgentPage extends PageObject implements Screen
{
    #[Hidden, FromContainer(AgentWorkReader::class)]
    public AgentWorkReader $work;

    #[Hidden, FromContainer(NotesAgentRequest::class)]
    public NotesAgentRequest $request;

    #[Hidden, FromContainer(AgentsApi::class)]
    public AgentsApi $agents;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(WaitingRecordReader::class)]
    public WaitingRecordReader $waiting;

    /**
     * What the agent did with its tools.
     *
     * @var LiveProp|list<StartedAgentActivityData>
     */
    #[Computed, DataCollectionOf(StartedAgentActivityData::class)]
    #[TypeScriptType('list<'.StartedAgentActivityData::class.'>')]
    public LiveProp|array $agentActivity {
        get => DataResolver::liveReadWithLateEvents($this->activity(...), $this->activityEvents(...));
    }

    /**
     * What the agent and the agent that started it wrote each other.
     *
     * @var LiveProp|list<TalkMessageData>
     */
    #[Computed, DataCollectionOf(TalkMessageData::class)]
    #[TypeScriptType('list<'.TalkMessageData::class.'>')]
    public LiveProp|array $agentTalk {
        get => DataResolver::liveReadWithLateEvents($this->talk(...), $this->talkEvents(...));
    }

    /**
     * What the agent asked that the viewer still has to answer.
     *
     * @var LiveProp|list<string>
     */
    #[Computed]
    #[TypeScriptType('list<string>')]
    public LiveProp|array $agentWaiting {
        get => DataResolver::liveReadWithLateSignals($this->requestedByAgent(...), $this->waiting->reloadSignals(...));
    }

    /**
     * What the opened line of the agent's work stands for, read when a line opens.
     *
     * @var OptionalProp|list<StartedAgentCallData>
     */
    #[Computed, DataCollectionOf(StartedAgentCallData::class)]
    public OptionalProp|array $childCalls {
        get => Inertia::optional($this->openedCall(...));
    }

    /**
     * The title, for the bar at the top and the tab of the browser.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->title());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('test_extension.agent.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'test-notes/Agent';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('test_extension.title'), route('test-notes.index'))];
    }

    /**
     * What the agent did, the newest first.
     *
     * @return list<StartedAgentActivityData>
     */
    private function activity(): array
    {
        return $this->work->activityOf($this->request->agentId());
    }

    /**
     * The messages the agent sent and got.
     *
     * @return list<TalkMessageData>
     */
    private function talk(): array
    {
        return $this->work->talkOf($this->request->agentId());
    }

    /**
     * The broadcasts after which the activity is read again.
     *
     * @return list<string>
     */
    private function activityEvents(): array
    {
        return $this->work->activityEvents($this->request->agentId());
    }

    /**
     * The broadcasts after which the talk is read again.
     *
     * @return list<string>
     */
    private function talkEvents(): array
    {
        return $this->work->talkEvents($this->request->agentId());
    }

    /**
     * The titles of what the agent asked, the one that waits longest first.
     *
     * @return list<string>
     */
    private function requestedByAgent(): array
    {
        $agents = $this->agents->findManyById([$this->request->agentId()]);
        $actorIds = $agents->map(static fn (AgentContract $agent): string => $agent->actorId)->values()->all();
        $filters = WaitingRecordFilters::for($this->current->actor())->askedBy(...$actorIds);

        return array_column($this->waiting->findMany($filters), 'title');
    }

    /**
     * What the opened line stands for.
     *
     * @return list<StartedAgentCallData>
     */
    private function openedCall(): array
    {
        return $this->work->openedCallOf($this->request->agentId(), $this->request->callKey());
    }
}
