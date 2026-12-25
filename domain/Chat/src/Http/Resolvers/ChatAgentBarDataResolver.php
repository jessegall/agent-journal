<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Http\Actions\PageActionAccess;
use App\Http\Data\ReaderSettingData;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\AgentMenuHeading;
use Domain\Chat\Contracts\AgentMenuSetting;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\AgentMenuHeadingData;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatAgentChoicesData;
use Domain\Chat\Data\ChatAgentData;
use Domain\Chat\Data\ChatAgentMenuData;
use Domain\Chat\Data\ChatStopData;
use Domain\Chat\Support\AgentAccountReader;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\PendingChangeReader;
use Domain\Chat\Support\ProjectChoiceReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStatuses;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\AgentStatus;
use Domain\Core\Agents\Enums\RestingStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Override;

/**
 * The status at the bottom of the chat's message box: what its agent is doing, and the agent as its menu shows it.
 *
 * @implements PageResolver<ChatAgentBarData>
 */
final class ChatAgentBarDataResolver implements PageResolver
{
    /**
     * @var Option<ChatStopData>
     */
    private Option $stop;

    /**
     * @var Option<AgentContract>
     */
    private Option $foundAgent;

    public function __construct(
        private readonly ConversationChat $chat,
        private readonly DriverRunStore $runs,
        private readonly DriverRegistry $drivers,
        private readonly ChatAgentReader $chatAgents,
        private readonly AgentsApi $agents,
        private readonly AgentStatuses $statuses,
        private readonly Journal $journal,
        private readonly ProjectChoiceReader $projectChoices,
        private readonly AgentAccountReader $accounts,
        private readonly PendingChangeReader $changes,
        private readonly PageActionAccess $access,
        private readonly CurrentActor $current,
    ) {}

    /**
     * The chat's agent bar.
     */
    #[Override]
    public function resolve(): ChatAgentBarData
    {
        $inbox = $this->chat->record();
        $foundAgent = $this->agentInChat();

        return $this->barOf($inbox, $foundAgent);
    }

    /**
     * The menu of the chat's agent; none for a chat without one.
     *
     * @return Option<ChatAgentMenuData>
     */
    public function menu(): Option
    {
        return $this->agentInChat()->map(fn (AgentContract $agent): ChatAgentMenuData => new ChatAgentMenuData(
            $this->chatAgentOf($agent),
            $this->headingsOf($agent),
        ));
    }

    /**
     * What other domains say of the agent at the top of its menu.
     *
     * @param  AgentContract  $agent
     * @return list<AgentMenuHeadingData>
     */
    private function headingsOf(AgentContract $agent): array
    {
        $headings = [...$this->journal->extensions()->implementing(AgentMenuHeading::class)->make()];

        return array_map(
            static fn (AgentMenuHeading $heading): AgentMenuHeadingData => $heading->headingOf($agent),
            $headings,
        );
    }

    /**
     * The chat's agent, shared by the bar, menu and live subscriptions.
     *
     * @return Option<AgentContract>
     */
    public function agentInChat(): Option
    {
        return $this->foundAgent ??= $this->chatAgents->agentOf($this->chat->record());
    }

    /**
     * The bar of the chat for its agent, when it has one.
     *
     * @param  InboxContract  $inbox
     * @param  Option<AgentContract>  $foundAgent
     * @return ChatAgentBarData
     */
    private function barOf(InboxContract $inbox, Option $foundAgent = new None()): ChatAgentBarData
    {
        $stop = $this->stopInChat();

        $agentStatus = $foundAgent->map(
            fn (AgentContract $agent): AgentStatus => $this->agents->findMany(
                AgentFilters::all()->only($agent->id),
                $this->statuses->inInbox($inbox->id),
            )->sole(),
        );

        $status = $agentStatus->map(static fn (AgentStatus $status): RestingStatus => $status->resting())
            ->getOrElse(RestingStatus::Idle);

        $startLine = $agentStatus->flatMap(static fn (AgentStatus $status): Option => $status->startLine);

        $location = $foundAgent->flatMap(
            fn (AgentContract $agent): Option => $this->projectChoices->locationOf($agent->actorId),
        );

        return ChatAgentBarData::builder()
            ->restingLabel($status->label())
            ->agent($foundAgent->map($this->chatAgentOf(...)))
            ->workingLabel(__('chat.agent_bar.working_label'))
            ->thinkingLabel(__('chat.agent_bar.thinking_label'))
            ->stop($stop)
            ->waitingLabel(__('chat.agent_bar.waiting_label'))
            ->waitingFor($agentStatus->flatMap($this->waitingForOf(...)))
            ->stoppingLabel(__('chat.agent_bar.stopping_label'))
            ->isOffline($status->is(RestingStatus::Offline))
            ->startLine($startLine)
            ->location($location)
            ->branch($foundAgent->flatMap(static fn (AgentContract $agent): Option => $agent->branch))
            ->change($foundAgent->flatMap($this->changes->changeOf(?, $inbox->id)))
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

    /**
     * The way to stop the turn that works for the chat; none when no turn runs.
     *
     * @return Option<ChatStopData>
     */
    public function stopInChat(): Option
    {
        $subject = $this->chat->runSubject();

        return $this->stop ??= $this->runs->findFirst(DriverRunFilters::bySubjects($subject)->working())
            ->map(ChatStopData::ofRun(...));
    }

    /**
     * The agent as the chat's menu shows it.
     */
    private function chatAgentOf(AgentContract $agent): ChatAgentData
    {
        $mark = $this->drivers->markOf($agent->driver);
        $href = route('agents.show', $agent->id);
        $settings = $this->settingsOf($agent);
        $accounts = $this->accounts->accountsFor($agent);
        $inboxId = $this->chat->recordId();

        $choices = Option::when(
            $accounts->isNotEmpty(),
            static fn (): ChatAgentChoicesData => ChatAgentChoicesData::of($agent, $inboxId, $accounts),
        );

        $isLocal = ! $agent->worksInAgentContainer;
        $lineKey = $isLocal ? 'chat.agent_bar.local_line' : 'chat.agent_bar.line';

        $line = __($lineKey, [
            'driver' => $mark->label,
            'model' => $agent->model->label(),
        ]);

        $contextMenu = RecordMenu::referenceTo(RecordReference::to(Agent::class, $agent->id));

        return ChatAgentData::builder()
            ->actorId($agent->actorId)
            ->name($agent->name)
            ->mark($mark)
            ->line($line)
            ->href($href)
            ->settings($settings)
            ->choices($choices)
            ->contextMenu($contextMenu)
            ->settingsNote($agent->driver::settingsNote())
            ->build();
    }

    /**
     * Every setting of another domain that has a choice for the agent the viewer may take.
     *
     * @param  AgentContract  $agent
     * @return list<ReaderSettingData>
     */
    private function settingsOf(AgentContract $agent): array
    {
        $viewer = $this->current->actor();
        $offered = [];

        foreach ($this->journal->extensions()->implementing(AgentMenuSetting::class)->make() as $extension) {
            foreach ($extension->settingOf($agent)->map($this->access->limit(?, $viewer)) as $setting) {
                $offered[] = $setting;
            }
        }

        return ReaderSettingData::withChoices($offered);
    }
}
