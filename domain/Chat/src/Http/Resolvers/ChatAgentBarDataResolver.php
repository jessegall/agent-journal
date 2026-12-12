<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Presence\PresenceReader;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatSubject;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatAgentData;
use Domain\Chat\Data\ChatAgentSettingData;
use Domain\Chat\Data\ChatStopData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Listeners\ShowAgentWait;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\AgentsStore;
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

    private const string THINKING_LABEL = 'thinking';

    private const string WAITING_LABEL = 'waiting';

    private const string MODEL_LABEL = 'Model';

    private const string EFFORT_LABEL = 'Effort';

    public function __construct(
        private ChatRequest $request,
        private AgentsStore $agents,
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
        $isWorking = ChatMark::isAgentWorkingIn($inbox->id);
        $active = $this->currentActivityOf($inbox->id, $isWorking, $foundAgent);
        $stop = $this->stopButtonOf($inbox->id, $isWorking);
        $waitingFor = $foundAgent->flatMap($this->waitOf(...));

        return new ChatAgentBarData(
            $active,
            $isWorking,
            $agent,
            self::MENU_LABEL,
            self::OPEN_AGENT_LABEL,
            self::ACTIVITY_LABEL,
            self::TERMINAL_LABEL,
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
     * What the chat's agent is doing: the newest tool it asked for while it works, or that it is idle or offline.
     *
     * @param  Option<Agent>  $agent
     * @return string
     */
    private function currentActivityOf(string $inboxId, bool $isWorking, Option $agent): string
    {
        $request = $this->runs->newestToolRequestOf(ChatSubject::PREFIX, $inboxId)->filter(
            static fn (): bool => $isWorking,
        );

        $isOffline = $agent->filterNot($this->isOnline(...))->isDefined();
        $resting = $isOffline ? self::OFFLINE : self::IDLE;

        return $request->map(self::toolLabelOf(...))->getOrElse($resting);
    }

    /**
     * Whether the agent's actor is online, giving signs such as hook calls.
     */
    private function isOnline(Agent $agent): bool
    {
        return $this->presence->isOnline($agent->actor_id);
    }

    /**
     * The words of a tool request: its detail, such as the command it runs, or the tool's name.
     */
    private static function toolLabelOf(DriverRunHookCallResource $request): string
    {
        return $request->detail->getOrElse($request->toolName->get());
    }

    /**
     * The way to stop the chat's agent: its open run while it works; none while it is idle.
     *
     * @return Option<ChatStopData>
     */
    private function stopButtonOf(string $inboxId, bool $isWorking): Option
    {
        $run = $this->runs->openRunOf(ChatSubject::PREFIX, $inboxId)->filter(static fn (): bool => $isWorking);

        return $run->map(static fn (DriverRun $open): ChatStopData => ChatStopData::ofRun($open->id));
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
