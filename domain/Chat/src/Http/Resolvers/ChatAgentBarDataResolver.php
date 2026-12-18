<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\ActorResolver;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Presence\PresenceReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Contracts\AwaitingState;
use App\Engine\States\KnownFrameReader;
use App\Http\Data\UsageData;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatAgentData;
use Domain\Chat\Data\ChatStopData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use Override;

/**
 * The status at the bottom of the chat's message box: what its agent is doing, and the agent as its menu shows it.
 *
 * @implements PageResolver<ChatAgentBarData>
 */
final readonly class ChatAgentBarDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private DriverRunStore $runs,
        private DriverRegistry $drivers,
        private PresenceReader $presence,
        private ActorResolver $actors,
        private KnownFrameReader $frames,
        private ChatAgentReader $chatAgents,
        private InboxesApi $inboxes,
        private AgentsApi $agents,
    ) {}

    /**
     * The chat's agent bar.
     */
    #[Override]
    public function resolve(): ChatAgentBarData
    {
        $inbox = $this->request->record();
        $foundAgent = $this->chatAgents->agentOf($inbox);

        return $this->barOf($inbox, $foundAgent);
    }

    /**
     * The chat's agent as its menu shows it; none for a chat without one.
     *
     * @return Option<ChatAgentData>
     */
    public function agent(): Option
    {
        $inbox = $this->request->record();

        return $this->chatAgents->agentOf($inbox)->map($this->chatAgentOf(...));
    }

    /**
     * Whether the chat's agent, when it has one, has messages it has not read yet.
     *
     * @param  Option<AgentResource>  $foundAgent
     * @param  InboxResource  $inbox
     * @return bool
     */
    private function hasUnreadFor(InboxResource $inbox, Option $foundAgent = new None()): bool
    {
        return $foundAgent->filter($this->hasUnreadMessagesFor(?, $inbox))->isDefined();
    }

    /**
     * The bar of the chat for its agent, when it has one.
     *
     * @param  InboxResource  $inbox
     * @param  Option<AgentResource>  $foundAgent
     * @return ChatAgentBarData
     */
    private function barOf(InboxResource $inbox, Option $foundAgent = new None()): ChatAgentBarData
    {
        $agent = $foundAgent->map($this->chatAgentOf(...));
        $stop = $this->stopButtonOf($inbox->id);

        $waitingFor = $foundAgent->flatMap(
            fn (AgentResource $found): Option => $this->waitingForOf($found, $this->hasUnreadFor($inbox, $foundAgent)),
        );

        $isWorking = $stop->isDefined();

        $restingLabel = self::restingLabelOf(
            $this->isStarting($inbox, $foundAgent),
            $this->isOffline($inbox, $foundAgent),
        );

        return ChatAgentBarData::from([
            'isWorking' => $isWorking,
            'restingLabel' => $restingLabel,
            'agent' => $agent,
            'workingLabel' => __('chat.agent_bar.working_label'),
            'thinkingLabel' => __('chat.agent_bar.thinking_label'),
            'stop' => $stop,
            'waitingLabel' => __('chat.agent_bar.waiting_label'),
            'waitingFor' => $waitingFor,
            'stoppingLabel' => __('chat.agent_bar.stopping_label'),
            'isOffline' => $this->isOffline($inbox, $foundAgent),
        ]);
    }

    /**
     * Whether it is offline.
     *
     * @param  InboxResource  $inbox
     * @param  Option<AgentResource>  $foundAgent
     * @return bool
     */
    private function isOffline(InboxResource $inbox, Option $foundAgent = new None()): bool
    {
        return ! $this->isStarting($inbox, $foundAgent) && $foundAgent->filterNot($this->isOnline(...))->isDefined();
    }

    /**
     * Whether it is starting.
     *
     * @param  InboxResource  $inbox
     * @param  Option<AgentResource>  $foundAgent
     * @return bool
     */
    private function isStarting(InboxResource $inbox, Option $foundAgent = new None()): bool
    {
        return $this->hasUnreadFor($inbox, $foundAgent) && ! $this->isAway($foundAgent);
    }

    /**
     * Whether it is away.
     *
     * @param  Option<AgentResource>  $foundAgent
     * @return bool
     */
    private function isAway(Option $foundAgent = new None()): bool
    {
        return $foundAgent->filter($this->chatAgents->isAway(...))->isDefined();
    }

    /**
     * What the bar says of an agent that runs no turn now: that it is starting on a message it has not read yet, which
     * an agent away in a place of its own never does, that it is offline, or that it is idle.
     */
    private static function restingLabelOf(bool $isStarting, bool $isOffline): string
    {
        if ($isStarting) {
            return __('chat.agent_bar.starting');
        }

        if ($isOffline) {
            return __('chat.agent_bar.offline');
        }

        return __('chat.agent_bar.idle');
    }

    /**
     * What the agent waits for: what it says it waits for, or its return while it is away with messages to read; none
     * while it waits for nothing.
     *
     * @param  AgentResource  $agent
     * @param  bool  $hasUnread
     * @return Option<string>
     */
    private function waitingForOf(AgentResource $agent, bool $hasUnread): Option
    {
        $actor = $this->actors->actorOf($agent->actorId);

        foreach ($this->frames->findState($actor, AwaitingState::class) as $wait) {
            return new Some($wait->title);
        }

        if ($this->isAwaited($agent, $hasUnread)) {
            return new Some(__('chat.agent_bar.until_back'));
        }

        return new None();
    }

    /**
     * Whether it is awaited.
     */
    private function isAwaited(AgentResource $agent, bool $hasUnread): bool
    {
        return $this->chatAgents->isAway($agent) && $hasUnread;
    }

    /**
     * Whether the chat holds a message the agent has not read.
     */
    private function hasUnreadMessagesFor(AgentResource $agent, InboxResource $inbox): bool
    {
        $actor = $this->actors->actorOf($agent->actorId);

        return $this->inboxes->hasUnreadMessages($inbox->id, $actor);
    }

    /**
     * The way to stop the turn that works for the chat; none when no turn runs.
     *
     * @param  string  $inboxId
     * @return Option<ChatStopData>
     */
    private function stopButtonOf(string $inboxId): Option
    {
        $subject = InboxSubject::of($inboxId);

        return $this->runs->workingRunOf($subject)->map(
            static fn (DriverRun $run): ChatStopData => ChatStopData::ofRun($run->id, $run->is_stop_requested),
        );
    }

    /**
     * Whether the agent's actor is online, giving signs such as hook calls.
     */
    private function isOnline(AgentResource $agent): bool
    {
        return $this->presence->isOnline($agent->actorId);
    }

    /**
     * The agent as the chat's menu shows it.
     */
    private function chatAgentOf(AgentResource $agent): ChatAgentData
    {
        $mark = $this->drivers->markOf($agent->driver);
        $href = route('agents.show', $agent->id);
        $settings = $this->agents->settings($agent->id);

        $isLocal = ! $agent->driver::worksInAgentContainer();
        $lineKey = $isLocal ? 'chat.agent_bar.local_line' : 'chat.agent_bar.line';
        $line = __($lineKey, ['driver' => $mark->label, 'model' => $agent->model->key()]);
        $context = $this->runs->contextPercentOf([$agent->actorId])->map(UsageData::ofContext(...));

        return ChatAgentData::from([
            'actorId' => $agent->actorId,
            'name' => $agent->name,
            'mark' => $mark,
            'line' => $line,
            'href' => $href,
            'settings' => $settings,
            'contextMenu' => RecordMenu::markOfReference(RecordReference::to(Agent::class, $agent->id)),
            'settingsNote' => $agent->driver::settingsNote(),
            'context' => $context,
        ]);
    }
}
