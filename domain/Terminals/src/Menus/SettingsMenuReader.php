<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Enums\StartItem;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the settings of the conversation a run belongs to: its agent's account, model and effort, offered from the same
 * lists as the start screen.
 */
#[Scoped]
final readonly class SettingsMenuReader
{
    /**
     * The items the settings show and change.
     */
    private const array SETTINGS_ITEMS = [StartItem::Account->value, StartItem::Model->value, StartItem::Effort->value];

    public function __construct(
        private StartMenuReader $start,
        private ChatAgentReader $chatAgents,
        private ProjectsApi $projects,
    ) {}

    /**
     * The settings screen of the run's conversation, naming the key its terminal switches back with and offering typing
     * only when that terminal can type.
     */
    public function settingsMenuOf(
        DriverRunContract $run,
        string $switchKey,
        bool $canType,
    ): SettingsMenu {
        $agent = $this->agentOfRun($run);
        $project = $this->projectOf($run);
        $selection = $this->chatAgents->chosenOf($agent)->with(['canType' => $canType]);

        $ownerId = $this->ownerOfRun($run);

        return $this->menuOf(
            $project,
            $ownerId,
            $agent,
            $selection,
            $switchKey,
            $run->isInTurn,
        );
    }

    /**
     * The settings screen of the project and agent for the selection.
     */
    private function menuOf(
        ProjectContract $project,
        string $ownerId,
        AgentContract $agent,
        StartSelection $selection,
        string $switchKey,
        bool $isWorking,
    ): SettingsMenu {
        $options = $this->start->optionsFor($ownerId, $selection);
        $items = $this->settingsItemsOf($options);
        $line = "{$project->name} · {$agent->name}";

        return new SettingsMenu(
            $line,
            $options->provider->label(),
            $items,
            $options->values(),
            $switchKey,
            $isWorking,
        );
    }

    /**
     * The project the run's conversation works in.
     */
    public function projectOf(DriverRunContract $run): ProjectContract
    {
        return $this->projects->findOrFailById(self::chatOfRun($run)->project_id);
    }

    /**
     * The id of the user the run's conversation belongs to.
     */
    public function ownerOfRun(DriverRunContract $run): string
    {
        return self::chatOfRun($run)->owner_id;
    }

    /**
     * The agent of the run's conversation.
     */
    public function agentOfRun(DriverRunContract $run): AgentContract
    {
        $chat = self::chatOfRun($run);

        return $this->chatAgents->agentOf($chat->asResource());
    }

    /**
     * The way a waiting message reaches the driver of the run's chat; none for a run of no terminal chat.
     *
     * @param  string  $runId
     * @return Option<string>
     */
    public function deliveryMethodOf(string $runId): Option
    {
        return TerminalChat::query()->forRun($runId)->option()->map($this->deliveryMethodOfChat(...));
    }

    /**
     * The way a waiting message reaches the driver of the chat, as its owner chose it or else the driver's default,
     * among the ways its terminal can use.
     */
    private function deliveryMethodOfChat(TerminalChat $chat): string
    {
        $agentSelection = $this->chatAgents->selectionOf($this->chatAgents->agentOf($chat->asResource()));
        $selection = $agentSelection->with(['canType' => $chat->can_type]);

        return $this->start->optionsFor($chat->owner_id, $selection)->deliveryMethod()->value;
    }

    /**
     * The start screen's items the settings show.
     *
     * @param  StartOptions  $options
     * @return list<TerminalMenuItemData>
     */
    private function settingsItemsOf(StartOptions $options): array
    {
        $address = route('terminals.menus.settings-choose', [], false);
        $items = $this->start->choiceItemsOf($options, $options->given, $address, 'settings');
        $settingsItems = array_values(array_filter($items, self::isSettingsItem(...)));
        $wakeItem = $this->start->wakeItemOf($options, $address, 'settings');

        return [...$settingsItems, $wakeItem];
    }

    /**
     * The conversation the run belongs to.
     */
    private static function chatOfRun(DriverRunContract $run): TerminalChat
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
