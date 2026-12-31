<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Actions\PageActionAccess;
use App\Http\Data\ReaderSettingData;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\AgentAccountWait;
use Domain\Chat\Contracts\AgentMenuHeading;
use Domain\Chat\Contracts\AgentMenuSetting;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\AgentMenuHeadingData;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatAgentChoicesData;
use Domain\Chat\Data\ChatAgentData;
use Domain\Chat\Data\ChatAgentMenuData;
use Domain\Chat\Support\AgentAccountReader;
use Domain\Chat\Support\ChatAgentBarReader;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\ViewerSwitches;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Sessions\Contracts\AgentSessionReader;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Collection;
use Override;

/**
 * The status at the bottom of the chat's message box: what its agent is doing, and the agent as its menu shows it.
 *
 * @implements PageResolver<ChatAgentBarData>
 */
final class ChatAgentBarDataResolver implements PageResolver
{
    /**
     * @var Option<AgentContract>
     */
    private Option $foundAgent;

    public function __construct(
        private readonly ConversationChat $chat,
        private readonly DriverRegistry $drivers,
        private readonly ChatAgentReader $chatAgents,
        private readonly Journal $journal,
        private readonly AgentAccountReader $accounts,
        private readonly PageActionAccess $access,
        private readonly CurrentActor $current,
        private readonly ChatAgentBarReader $bars,
        private readonly ViewerSwitches $switches,
        private readonly AgentSessionReader $sessions,
        private readonly ActorResolver $actors,
    ) {}

    /**
     * The chat's agent bar.
     */
    #[Override]
    public function resolve(): ChatAgentBarData
    {
        $inbox = $this->chat->record();
        $foundAgent = $this->agentInChat();

        return $this->bars->barOf($inbox, $foundAgent);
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
            $this->switches->offeredFor($agent),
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
        return array_map(
            static fn (AgentMenuHeading $heading): AgentMenuHeadingData => $heading->headingOf($agent),
            [...$this->journal->extensions()->implementing(AgentMenuHeading::class)->make()],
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
     * The agent as the chat's menu shows it.
     */
    private function chatAgentOf(AgentContract $agent): ChatAgentData
    {
        $mark = $this->drivers->markOf($agent->driver);
        $href = route('agents.show', $agent->id);
        $settings = $this->settingsOf($agent);
        $accounts = $this->accounts->listedFor($agent);
        $wait = $this->waitOf($agent);
        $inboxId = $this->chat->recordId();

        $keptDrivers = $this->sessions->driversOf($this->actors->actorOf($agent->actorId));

        $choices = Option::when(
            $accounts->isNotEmpty(),
            static fn (): ChatAgentChoicesData => ChatAgentChoicesData::of(
                $agent,
                $inboxId,
                $accounts,
                $wait,
                $keptDrivers,
            ),
        );

        $isLocal = ! $agent->worksInAgentContainer;
        $lineKey = $isLocal ? 'chat.agent_bar.local_line' : 'chat.agent_bar.line';

        $line = __($lineKey, [
            'driver' => $mark->label,
            'model' => $agent->modelLabel(),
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
     * What the agent waits for before it goes on with the account chosen for it.
     *
     * @param  AgentContract  $agent
     * @return Option<string>
     */
    private function waitOf(AgentContract $agent): Option
    {
        $waits = $this->journal->extensions()->implementing(AgentAccountWait::class)->make();

        return $agent->nextChoice->flatMap(static fn (): Option => new Collection([...$waits])
            ->map(static fn (AgentAccountWait $wait): Option => $wait->waitOf($agent))
            ->first(static fn (Option $words): bool => $words->isDefined(), new None()));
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
