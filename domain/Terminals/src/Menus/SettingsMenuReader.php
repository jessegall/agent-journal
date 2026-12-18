<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Resources\ProjectResource;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Models\TerminalChat;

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
        private ChatAgentReader $chatAgents,
        private ProjectsApi $projects,
    ) {}

    /**
     * The settings screen of the run's conversation, naming the key its terminal switches back with and offering typing
     * only when that terminal can type.
     */
    public function settingsMenuOf(DriverRun $run, string $switchKey, bool $canType): SettingsMenu
    {
        $chat = self::chatOfRun($run);
        $agent = $this->chatAgents->agentOf($chat);
        $project = $this->projects->findOrFail($chat->project_id);
        $selection = $this->chatAgents->selectionOf($agent)->with(['canType' => $canType]);

        return $this->menuOf($project, $agent, $selection, $switchKey, $run->isTurnOpen());
    }

    /**
     * The settings screen of the project and agent for the selection.
     */
    private function menuOf(
        ProjectResource $project,
        AgentResource $agent,
        StartSelection $selection,
        string $switchKey,
        bool $isWorking,
    ): SettingsMenu {
        $items = $this->settingsItemsOf($project, $selection);
        $program = $this->start->providerOf($selection->program)->label();
        $line = "{$project->name} · {$agent->name}";
        $chosen = $this->start->valuesOf($project, $this->start->resolved($project, $selection));

        return new SettingsMenu(
            $line,
            $program,
            $items,
            $chosen,
            $switchKey,
            $isWorking,
        );
    }

    /**
     * The project the run's conversation works in.
     */
    public function projectOf(DriverRun $run): ProjectResource
    {
        return $this->projects->findOrFail(self::chatOfRun($run)->project_id);
    }

    /**
     * The agent of the run's conversation.
     */
    public function agentOfRun(DriverRun $run): AgentResource
    {
        return $this->chatAgents->agentOf(self::chatOfRun($run));
    }

    /**
     * The owner's local account of the chosen program, which keeps how a waiting message reaches it.
     */
    public function localAccountOf(ProjectResource $project, StartSelection $chosen): Account
    {
        $provider = $this->start->providerOf($chosen->program);

        return Account::query()->localOf($project->actorId, $provider)->firstOrFail();
    }

    /**
     * The way a waiting message reaches the program of the run's chat; none for a run of no terminal chat.
     *
     * @param  string  $runId
     * @return Option<string>
     */
    public function deliveryMethodOf(string $runId): Option
    {
        return TerminalChat::query()->forRun($runId)->option()->map($this->deliveryMethodOfChat(...));
    }

    /**
     * The way a waiting message reaches the program of the chat, as its owner chose it or else the program's default,
     * among the ways its terminal can use.
     */
    private function deliveryMethodOfChat(TerminalChat $chat): string
    {
        $project = $this->projects->findOrFail($chat->project_id);
        $agentSelection = $this->chatAgents->selectionOf($this->chatAgents->agentOf($chat));
        $selection = $agentSelection->with(['canType' => $chat->can_type]);

        return $this->start->deliveryMethodFor($project, $selection)->value;
    }

    /**
     * The start screen's items the settings show.
     *
     * @param  ProjectResource  $project
     * @param  StartSelection  $selection
     * @return list<TerminalMenuItemData>
     */
    private function settingsItemsOf(ProjectResource $project, StartSelection $selection): array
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
     * The conversation the run belongs to.
     */
    private static function chatOfRun(DriverRun $run): TerminalChat
    {
        return TerminalChat::query()->forRun($run->id)->firstOrFail();
    }

    /**
     * Whether the item is one the settings show.
     */
    private static function isSettingsItem(TerminalMenuItemData $item): bool
    {
        return in_array($item->key, self::SETTINGS_ITEMS, true);
    }
}
