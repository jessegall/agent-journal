<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Presence\PresenceReader;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatAgentData;
use Domain\Chat\Data\ChatAgentSettingData;
use Domain\Chat\Data\ChatStopData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Listeners\ShowAgentWait;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\Option;

/**
 * The bar under the chat's composer: what its agent is doing and the agent its menu opens.
 *
 * @implements PageResolver<ChatAgentBarData>
 */
final readonly class ChatAgentBarDataResolver implements PageResolver
{
    private const string IDLE = 'Idle';

    private const string OFFLINE = 'Offline';

    private const string MENU_LABEL = 'Agent menu';

    private const string OPEN_AGENT_LABEL = 'Open the agent';

    private const string ACTIVITY_LABEL = 'Recent activity';

    private const string TERMINAL_LABEL = 'Terminal';

    private const string WORKING_LABEL = 'working';

    private const string THINKING_LABEL = 'thinking';

    private const string WAITING_LABEL = 'waiting';

    private const string MODEL_LABEL = 'Model';

    private const string EFFORT_LABEL = 'Effort';

    public function __construct(
        private ChatRequest $request,
        private AgentsApi $agents,
        private DriverRunStore $runs,
        private DriverRegistry $drivers,
        private AccountProviderRegistry $providers,
        private ShowAgentWait $waits,
        private PresenceReader $presence,
    ) {}

    /**
     * The chat's agent bar.
     */
    public function resolve(): ChatAgentBarData
    {
        $inbox = $this->request->record();
        $foundAgent = $this->agentOf($inbox);
        $agent = $foundAgent->map($this->chatAgentOf(...));
        $stop = $this->stopButtonOf($inbox->id);
        $waitingFor = $foundAgent->flatMap($this->waitOf(...));
        $isWorking = $stop->isDefined();
        $restingLabel = $this->restingLabelOf($foundAgent);

        return new ChatAgentBarData(
            $isWorking,
            $restingLabel,
            $agent,
            self::MENU_LABEL,
            self::OPEN_AGENT_LABEL,
            self::ACTIVITY_LABEL,
            self::TERMINAL_LABEL,
            self::WORKING_LABEL,
            self::THINKING_LABEL,
            $stop,
            self::WAITING_LABEL,
            $waitingFor,
        );
    }

    /**
     * The chat's agent; none for a chat without one.
     *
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
     * @return Option<string>
     */
    private function waitOf(Agent $agent): Option
    {
        return $this->waits->waitOf($agent->actor_id);
    }

    /**
     * The way to stop the turn that works for the chat; none when no turn runs.
     *
     * @return Option<ChatStopData>
     */
    private function stopButtonOf(string $inboxId): Option
    {
        $subject = InboxSubject::of($inboxId);
        $run = $this->runs->workingRunOf($subject);

        return $run->map(static fn (DriverRun $working): ChatStopData => ChatStopData::ofRun($working->id));
    }

    /**
     * What an agent without a running turn is: idle, or offline when it gave no sign for a while.
     *
     * @param  Option<Agent>  $agent
     * @return string
     */
    private function restingLabelOf(Option $agent): string
    {
        $isOffline = $agent->filterNot($this->isOnline(...))->isDefined();

        if ($isOffline) {
            return self::OFFLINE;
        }

        return self::IDLE;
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
        ]);
    }

    /**
     * The settings of the agent its menu offers: the provider's models and efforts, the agent's own marked.
     *
     * @return list<ChatAgentSettingData>
     */
    private static function settingsOf(Agent $agent, AccountProvider $provider): array
    {
        $models = $provider->modelKeys();
        $efforts = $provider->effortKeys();
        $currentModel = $agent->model->key();
        $currentEffort = $agent->effort->key();

        return [
            ChatAgentSettingData::ofValues(self::MODEL_LABEL, $agent->id, 'model', $models, $currentModel),
            ChatAgentSettingData::ofValues(self::EFFORT_LABEL, $agent->id, 'effort', $efforts, $currentEffort),
        ];
    }
}
