<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Models\TerminalChat;
use PhpOption\Option;

/**
 * Reads the settings of the conversation a run belongs to: its agent's account, model and effort, offered from the same
 * lists as the start screen.
 */
final readonly class SettingsMenuReader
{
    /**
     * The items the settings show and change.
     */
    private const array SETTINGS_ITEMS = [
        'account',
        'model',
        'effort',
    ];

    public function __construct(
        private StartMenuReader $start,
        private AgentsApi $agents,
        private ActorsApi $actors,
        private ProjectsApi $projects,
        private AccountProviderRegistry $providers,
    ) {}

    /**
     * The settings screen of the run's conversation, naming the key its terminal switches back with and offering typing
     * only when that terminal can type.
     */
    public function settingsMenuOf(DriverRun $run, string $switchKey, bool $canType): SettingsMenu
    {
        $agent = $this->agentOfRun($run);
        $project = $this->projectOf($run);
        $selection = self::selectionOf($agent)->withCanType($canType);
        $items = $this->settingsItemsOf($project, $selection);
        $program = $this->providers->of($selection->program)->label();
        $line = "{$project->name} · {$agent->name}";
        $chosen = $this->start->valuesOf($project, $this->start->resolved($project, $selection));

        return new SettingsMenu($line, $program, $items, $chosen, $switchKey);
    }

    /**
     * The project the run's conversation works in.
     */
    public function projectOf(DriverRun $run): Project
    {
        $chat = TerminalChat::query()->ofRun($run->id)->firstOrFail();

        return $this->projects->findOrFail($chat->project_id);
    }

    /**
     * The agent of the run's conversation.
     */
    public function agentOfRun(DriverRun $run): Agent
    {
        $chat = TerminalChat::query()->ofRun($run->id)->firstOrFail();

        return $this->agentOfChat($chat);
    }

    /**
     * The agent of the conversation.
     */
    public function agentOfChat(TerminalChat $chat): Agent
    {
        $actor = $this->actors->findOrFail($chat->agent_actor_id);

        return $this->agents->forActor($actor)->get();
    }

    /**
     * The agent's account, model and effort, with the program of its account.
     */
    public static function selectionOf(Agent $agent): StartSelection
    {
        $account = Account::query()->findOrFail($agent->account_id);

        return StartSelection::ofAgent($agent, $account->provider);
    }

    /**
     * The owner's local account of the chosen program, which keeps how a waiting message reaches it.
     */
    public function localAccountOf(Project $project, StartSelection $chosen): Account
    {
        $provider = $this->providers->of($chosen->program);

        return Account::query()->localOf($project->actor_id, $provider)->firstOrFail();
    }

    /**
     * The way a waiting message reaches the program of the run's chat; none for a run of no terminal chat.
     *
     * @param  string  $runId
     * @return Option<string>
     */
    public function wakeWayOf(string $runId): Option
    {
        return TerminalChat::query()->ofRun($runId)->option()->map($this->wakeWayOfChat(...));
    }

    /**
     * The way a waiting message reaches the program of the chat, as its owner chose it or else the program's default.
     */
    private function wakeWayOfChat(TerminalChat $chat): string
    {
        $project = $this->projects->findOrFail($chat->project_id);
        $selection = self::selectionOf($this->agentOfChat($chat));

        return $this->start->resolved($project, $selection)->wake;
    }

    /**
     * The start screen's items the settings show.
     *
     * @param  Project  $project
     * @param  StartSelection  $selection
     * @return list<TerminalMenuItemData>
     */
    private function settingsItemsOf(Project $project, StartSelection $selection): array
    {
        $address = route('terminals.menus.settings-choose', [], false);
        $items = $this->start->choiceItemsOf($project, $selection, $address, 'settings');
        $settingsItems = array_values(array_filter($items, self::isSettingsItem(...)));
        $wakeItem = $this->start->wakeItemOf($project, $selection, $address, 'settings');

        return [
            ...$settingsItems,
            $wakeItem,
        ];
    }

    /**
     * Whether the item is one the settings show.
     */
    private static function isSettingsItem(TerminalMenuItemData $item): bool
    {
        return in_array($item->key, self::SETTINGS_ITEMS, true);
    }
}
