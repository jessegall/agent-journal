<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\ActorResolver;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Presence\PresenceReader;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatAgentData;
use Domain\Chat\Data\ChatAgentSettingData;
use Domain\Chat\Data\ChatStopData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\AgentWaitCache;
use Domain\Chat\Support\AwayAgentReader;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Override;
use PhpOption\Option;

/**
 * The bar under the chat's composer: what its agent is doing and the agent its menu opens.
 *
 * @implements PageResolver<ChatAgentBarData>
 */
final readonly class ChatAgentBarDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private AgentsApi $agents,
        private DriverRunStore $runs,
        private DriverRegistry $drivers,
        private AccountProviderRegistry $providers,
        private AgentWaitCache $waits,
        private PresenceReader $presence,
        private ActorResolver $actors,
        private AwayAgentReader $awayAgents,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The chat's agent bar.
     */
    #[Override]
    public function resolve(): ChatAgentBarData
    {
        $inbox = $this->request->record();
        $foundAgent = $this->agentOf($inbox);
        $agent = $foundAgent->map($this->chatAgentOf(...));
        $stop = $this->stopButtonOf($inbox->id);
        $waitingFor = $foundAgent->flatMap($this->waitOf(...))->orElse($this->returnAwaitedIn($inbox));

        $isStarting = $foundAgent
            ->filter(fn (Agent $agent): bool => $this->hasUnreadMessagesFor($agent, $inbox))
            ->isDefined();

        $isOffline = ! $isStarting && $foundAgent->filterNot($this->isOnline(...))->isDefined();
        $restingLabel = self::restingLabelOf($isStarting, $isOffline);

        return new ChatAgentBarData(
            $stop->isDefined(),
            $restingLabel,
            $agent,
            __('chat.agent_bar.menu_label'),
            __('chat.agent_bar.open_agent_label'),
            __('chat.agent_bar.working_label'),
            __('chat.agent_bar.thinking_label'),
            $stop,
            __('chat.agent_bar.waiting_label'),
            $waitingFor,
            __('chat.agent_bar.stopping_label'),
            $isOffline,
        );
    }

    /**
     * What the bar says of an agent that runs no turn now: that it is starting on a message it has not read yet, that
     * it is offline, or that it is idle.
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
     * The chat's agent; none for a chat without one.
     *
     * @param  Inbox  $inbox
     * @return Option<Agent>
     */
    private function agentOf(Inbox $inbox): Option
    {
        $memberIds = $inbox->memberActorIds();
        $agent = $this->agents->forActorIds($memberIds)->first();

        return Option::fromValue($agent);
    }

    /**
     * The title of what the agent says it waits for; none while it waits for nothing.
     *
     * @param  Agent  $agent
     * @return Option<string>
     */
    private function waitOf(Agent $agent): Option
    {
        return $this->waits->waitOf($agent->actor_id);
    }

    /**
     * That the chat waits until its agent is back, while that agent is away and has messages to read.
     *
     * @param  Inbox  $inbox
     * @return Option<string>
     */
    private function returnAwaitedIn(Inbox $inbox): Option
    {
        return $this->awayAgents
            ->agentOf($inbox)
            ->filter(fn (Agent $agent): bool => $this->hasUnreadMessagesFor($agent, $inbox))
            ->map(static fn (): string => __('chat.agent_bar.until_back'));
    }

    /**
     * Whether the chat holds a message the agent has not read.
     */
    private function hasUnreadMessagesFor(Agent $agent, Inbox $inbox): bool
    {
        $actor = $this->actors->actorOf($agent->actor_id);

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
    private function isOnline(Agent $agent): bool
    {
        return $this->presence->isOnline($agent->actor_id);
    }

    /**
     * The agent as the chat's menu shows it.
     */
    private function chatAgentOf(Agent $agent): ChatAgentData
    {
        $mark = $this->drivers->markOf($agent->driver);
        $href = route('agents.show', $agent->id);
        $provider = $this->providers->ofAgentDriver($agent->driver);

        $settings = $provider->map(
            static fn (AccountProvider $known): array => self::settingsOf($agent, $known),
        )->getOrElse([]);

        $line = "{$mark->label} · {$agent->model->key()}";

        return ChatAgentData::from([
            'actorId' => $agent->actor_id,
            'name' => $agent->name,
            'mark' => $mark,
            'line' => $line,
            'href' => $href,
            'settings' => $settings,
            'contextMenu' => RecordMenu::markOf($agent),
        ]);
    }

    /**
     * The settings of the agent its menu offers: the provider's models and efforts, the agent's own marked.
     *
     * @param  Agent  $agent
     * @param  AccountProvider  $provider
     * @return list<ChatAgentSettingData>
     */
    private static function settingsOf(Agent $agent, AccountProvider $provider): array
    {
        $models = $provider->modelKeys();
        $efforts = $provider->effortKeys();
        $currentModel = $agent->model->key();
        $currentEffort = $agent->effort->key();

        return [
            ChatAgentSettingData::ofValues(__('chat.agent_bar.model_label'), $agent->id, 'model', $models, $currentModel),
            ChatAgentSettingData::ofValues(__('chat.agent_bar.effort_label'), $agent->id, 'effort', $efforts, $currentEffort),
        ];
    }
}
