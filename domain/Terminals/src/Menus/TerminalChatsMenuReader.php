<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Carbon;

/**
 * Reads the earlier conversations screen of a folder's owner in its project.
 */
final readonly class TerminalChatsMenuReader
{
    /**
     * The most conversations the screen lists, the latest used; older ones stay on the journal's pages.
     */
    private const int SHOWN_CHAT_LIMIT = 100;

    public function __construct(private ChatAgentReader $chatAgents, private InboxesApi $inboxes) {}

    /**
     * The screen of the owner's latest conversations in the project, newest first, with their times in the zone; only those on
     * the driver when one is named. Their agents and accounts are read once for the whole list.
     *
     * @param  ProjectContract  $project
     * @param  string  $timeZone
     * @param  Option<string>  $driver
     * @return TerminalChatsMenu
     */
    public function chatsMenuOf(
        ProjectContract $project,
        string $timeZone,
        Option $driver = new None(),
    ): TerminalChatsMenu {
        $chats = TerminalChat::query()
            ->forProject($project->id)
            ->forOwner($project->keyUser())
            ->withTerminalWindow()
            ->latestUsed(self::SHOWN_CHAT_LIMIT)
            ->get()
            ->values()
            ->all();

        $items = $this->itemsOf($chats, $project, $timeZone, $driver);

        return new TerminalChatsMenu($project->name, $items);
    }

    /**
     * The items of the conversations on the driver requested, without those whose agent or inbox was deleted; their agents
     * and accounts are read once. One that shares its name with another has the name of its agent beside it.
     *
     * @param  list<TerminalChat>  $chats
     * @param  ProjectContract  $project
     * @param  string  $timeZone
     * @param  Option<string>  $driver
     * @return list<TerminalMenuItemData>
     */
    private function itemsOf(
        array $chats,
        ProjectContract $project,
        string $timeZone,
        Option $driver = new None(),
    ): array {
        $agents = $this->chatAgents->agentsOf($chats);
        $selections = $this->chatAgents->selectionsOf($agents);
        $shown = [];

        foreach ($chats as $chat) {
            $selection = Option::fromArraysValue($selections, $chat->agent_actor_id);

            if ($selection->filter(self::isShownFor($driver, ?))->isDefined()) {
                $shown[] = $chat;
            }
        }

        $names = $this->namesOf($shown, $agents, $project);
        $uses = array_count_values($names);
        $items = [];

        foreach ($shown as $chat) {
            foreach (Option::fromValue($names[$chat->id] ?? null) as $name) {
                $isShared = $uses[$name] > 1;
                $agentName = $agents[$chat->agent_actor_id]->name;
                $label = $this->labelOf($isShared, $name, $agentName);

                $items[] = self::itemOf($chat, $label, $timeZone);
            }
        }

        return $items;
    }

    /**
     * The name of each conversation by its id, without those whose inbox was deleted. One that only has the name of the
     * project gets that of its agent.
     *
     * @param  list<TerminalChat>  $chats
     * @param  array<string, AgentContract>  $agents
     * @param  ProjectContract  $project
     * @return array<string, string>
     */
    private function namesOf(array $chats, array $agents, ProjectContract $project): array
    {
        $inboxIds = array_map(self::inboxIdOf(...), $chats);
        $inboxes = $this->inboxes->findManyById($inboxIds);
        $names = [];

        foreach ($chats as $chat) {
            foreach (Option::fromValue($inboxes->get($chat->inbox_id)) as $inbox) {
                $isNamedAfterProject = $inbox->label === $project->name;

                $names[$chat->id] = $isNamedAfterProject ? $agents[$chat->agent_actor_id]->name : $inbox->label;
            }
        }

        return $names;
    }

    /**
     * The name of a conversation with that of its agent beside it, unless it already is that name.
     */
    private static function nameWithAgent(string $name, string $agentName): string
    {
        if ($name === $agentName) {
            return $name;
        }

        return "{$name} · {$agentName}";
    }

    /**
     * Whether a conversation on the selection's driver shows for the driver requested; all show when none was.
     *
     * @param  Option<string>  $driver
     * @param  StartSelection  $selection
     * @return bool
     */
    private static function isShownFor(Option $driver, StartSelection $selection): bool
    {
        return $driver->isEmpty() || $driver->isSameAs($selection->driver);
    }

    /**
     * The id of the conversation's inbox.
     */
    private static function inboxIdOf(TerminalChat $chat): string
    {
        return $chat->inbox_id;
    }

    /**
     * One conversation: its name and when it was last used, or that another terminal has it open.
     */
    private static function itemOf(TerminalChat $chat, string $name, string $timeZone): TerminalMenuItemData
    {
        $line = self::lineOf($chat, $timeZone);

        return TerminalMenuItemData::of($chat->id, $name)->withDetail($line)->onSelectWithKey('continue_chat', 'chat');
    }

    /**
     * That another terminal has the conversation open, or else when it was last used.
     */
    private static function lineOf(TerminalChat $chat, string $timeZone): string
    {
        if ($chat->isOpen()) {
            return __('terminals.menus.chats.open_elsewhere');
        }

        $usedAt = $chat->updated_at ?? now();

        return self::timeOf($usedAt->setTimezone($timeZone));
    }

    /**
     * When a conversation was last used, such as Yesterday, 16:42 or Monday, 09:14.
     */
    private static function timeOf(Carbon $usedAt): string
    {
        $clock = $usedAt->format('H:i');

        return match (true) {
            $usedAt->isToday() => __('terminals.menus.chats.today', ['time' => $clock]),
            $usedAt->isYesterday() => __('terminals.menus.chats.yesterday', ['time' => $clock]),
            $usedAt->greaterThan(now()->subWeek()) => "{$usedAt->format('l')}, {$clock}",
            default => "{$usedAt->format('j M')}, {$clock}",
        };
    }

    /**
     * The label of the chat.
     */
    private function labelOf(bool $isShared, string $name, string $agentName): string
    {
        if (! $isShared) {
            return $name;
        }

        return self::nameWithAgent($name, $agentName);
    }
}
