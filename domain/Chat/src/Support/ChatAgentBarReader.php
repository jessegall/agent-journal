<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AgentStatuses;
use Domain\Core\Agents\Dto\AgentStatus;
use Domain\Core\Agents\Enums\RestingStatus;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Reads what the bar at the bottom of a chat says of its agent while no turn runs, and the words it has for one.
 */
final readonly class ChatAgentBarReader
{
    public function __construct(
        private AgentsApi $agents,
        private AgentStatuses $statuses,
        private ProjectChoiceReader $projectChoices,
        private PendingChangeReader $changes,
        private ChatNoticeReader $notices,
        private ChatAgentTurnReader $turns,
    ) {}

    /**
     * The bar of the chat for its agent, when it has one; the same for everybody in the chat.
     *
     * @param  InboxContract  $inbox
     * @param  Option<AgentContract>  $foundAgent
     * @return ChatAgentBarData
     */
    public function barOf(InboxContract $inbox, Option $foundAgent = new None()): ChatAgentBarData
    {
        // Read before the rest, so what happens meanwhile makes this value the older one, never the newer one.
        $moment = $this->turns->momentIn($inbox->id);
        $needsUser = $this->notices->waitingAmong([$inbox->id => $inbox->memberActorIds()]) !== [];

        $agentStatus = $foundAgent->map(
            fn (AgentContract $agent): AgentStatus => $this->agents->findMany(
                AgentFilters::all()->only($agent->id),
                $this->statuses->inInbox($inbox->id),
            )->sole(),
        );

        $status = $agentStatus->map(static fn (AgentStatus $status): RestingStatus => $status->resting())
            ->getOrElse(RestingStatus::Idle);

        $isStarting = $agentStatus->filter(static fn (AgentStatus $status): bool => $status->isStarting)->isDefined();
        $startLine = $agentStatus->flatMap(static fn (AgentStatus $status): Option => $status->startLine);

        $location = $foundAgent->flatMap(
            fn (AgentContract $agent): Option => $this->projectChoices->locationOf($agent->actorId),
        );

        $needsUserLabel = __('chat.agent_bar.needs_you');
        $workingLabel = $needsUser ? $needsUserLabel : __('chat.agent_bar.working_label');
        $thinkingLabel = $needsUser ? $needsUserLabel : __('chat.agent_bar.thinking_label');

        return ChatAgentBarData::builder()
            ->restingLabel($status->label())
            ->agentActorId($foundAgent->map(static fn (AgentContract $agent): string => $agent->actorId))
            ->workingLabel($workingLabel)
            ->thinkingLabel($thinkingLabel)
            ->waitingLabel(__('chat.agent_bar.waiting_label'))
            ->waitingFor($agentStatus->flatMap($this->waitingForOf(...)))
            ->stoppingLabel(__('chat.agent_bar.stopping_label'))
            ->isOffline($status->is(RestingStatus::Offline))
            ->isStarting($isStarting)
            ->startLine($startLine)
            ->startWait($agentStatus->flatMap(static fn (AgentStatus $status): Option => $status->startWait))
            ->location($location)
            ->branch($foundAgent->flatMap(static fn (AgentContract $agent): Option => $agent->branch))
            ->change($foundAgent->flatMap($this->changes->changeOf(?, $inbox->id)))
            ->moment($moment)
            ->build();
    }

    /**
     * What the agent waits for: what it says it waits for, or its return while it is away and owes the chat a reply; none
     * while it waits for nothing.
     *
     * @param  AgentStatus  $status
     * @return Option<string>
     */
    private function waitingForOf(AgentStatus $status): Option
    {
        $awaitsReturn = $status->owesReply && $status->isAway;

        return $status->awaited
            ->orElse(Option::when($awaitsReturn, static fn (): string => __('chat.agent_bar.until_back')));
    }
}
