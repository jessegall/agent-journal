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
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\AwaitingState;
use App\Engine\States\KnownFrameReader;
use App\Http\Data\UsageData;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatAgentData;
use Domain\Chat\Data\ChatStopData;
use Domain\Chat\Enums\RestingStatus;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\States\Contracts\ReplyOwingState;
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
     * The bar of the chat for its agent, when it has one.
     *
     * @param  InboxResource  $inbox
     * @param  Option<AgentResource>  $foundAgent
     * @return ChatAgentBarData
     */
    private function barOf(InboxResource $inbox, Option $foundAgent = new None()): ChatAgentBarData
    {
        $stop = $this->stopButtonOf($inbox->id);
        $status = $foundAgent->map($this->restingStatusOf(?, $inbox))->getOrElse(RestingStatus::Idle);

        return ChatAgentBarData::builder()
            ->isWorking($stop->isDefined())
            ->restingLabel($status->label())
            ->agent($foundAgent->map($this->chatAgentOf(...)))
            ->workingLabel(__('chat.agent_bar.working_label'))
            ->thinkingLabel(__('chat.agent_bar.thinking_label'))
            ->stop($stop)
            ->waitingLabel(__('chat.agent_bar.waiting_label'))
            ->waitingFor($foundAgent->flatMap($this->waitingForOf(?, $inbox)))
            ->stoppingLabel(__('chat.agent_bar.stopping_label'))
            ->isOffline($status->is(RestingStatus::Offline))
            ->build();
    }

    /**
     * How the agent is while it runs no turn: starting while it owes the chat a reply it does not work on yet, which an
     * agent away in a place of its own never does.
     */
    private function restingStatusOf(AgentResource $agent, InboxResource $inbox): RestingStatus
    {
        if ($this->chatAgents->isAway($agent)) {
            return RestingStatus::Offline;
        }

        if ($this->owesReplyIn($inbox, $agent)) {
            return RestingStatus::Starting;
        }

        if ($this->presence->isOnline($agent->actorId)) {
            return RestingStatus::Idle;
        }

        return RestingStatus::Offline;
    }

    /**
     * What the agent waits for: what it says it waits for, or its return while it is away and owes the chat a reply; none
     * while it waits for nothing.
     *
     * @param  AgentResource  $agent
     * @param  InboxResource  $inbox
     * @return Option<string>
     */
    private function waitingForOf(AgentResource $agent, InboxResource $inbox): Option
    {
        $actor = $this->actors->actorOf($agent->actorId);

        foreach ($this->frames->findState($actor, AwaitingState::class) as $wait) {
            return new Some($wait->title);
        }

        return $this->chatAgents->awayAgentOf($inbox)
            ->filter($this->owesReplyIn($inbox, ?))
            ->map(static fn (): string => __('chat.agent_bar.until_back'));
    }

    /**
     * Whether the agent owes the chat a reply it does not work on yet.
     */
    private function owesReplyIn(InboxResource $inbox, AgentResource $agent): bool
    {
        $states = $this->frames->statesOf($this->actors->actorOf($agent->actorId));

        return array_any(
            $states,
            static fn (ActorState $state): bool => $state instanceof ReplyOwingState
                && $state->awaitsTurnIn($inbox->id),
        );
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
     * The agent as the chat's menu shows it.
     */
    private function chatAgentOf(AgentResource $agent): ChatAgentData
    {
        $mark = $this->drivers->markOf($agent->driver);
        $href = route('agents.show', $agent->id);
        $settings = $this->agents->settings($agent->id);

        $isLocal = ! $agent->driver::worksInAgentContainer();
        $lineKey = $isLocal ? 'chat.agent_bar.local_line' : 'chat.agent_bar.line';

        $line = __($lineKey, [
            'driver' => $mark->label,
            'model' => $agent->model->key(),
        ]);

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
