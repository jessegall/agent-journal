<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Projects\Resources\ProjectResource;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Menus\Actions\ContinueChat;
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
    private const int SHOWN_CHATS = 100;

    public function __construct(private ChatAgentReader $chatAgents, private InboxesApi $inboxes) {}

    /**
     * The screen of the owner's latest conversations in the project, newest first, with their times in the zone; only those on
     * the program when one is named. Their agents and accounts are read once for the whole list.
     *
     * @param  ProjectResource  $project
     * @param  string  $timeZone
     * @param  Option<string>  $program
     * @return TerminalChatsMenu
     */
    public function chatsMenuOf(
        ProjectResource $project,
        string $timeZone,
        Option $program = new None(),
    ): TerminalChatsMenu {
        $chats = TerminalChat::query()
            ->forProject($project->id)
            ->forOwner($project->actorId)
            ->latestUsed(self::SHOWN_CHATS)
            ->get()
            ->values()
            ->all();

        $items = $this->itemsOf($chats, $timeZone, $program);

        return new TerminalChatsMenu($project->name, $items);
    }

    /**
     * The items of the conversations on the program requested; their agents and accounts are read once.
     *
     * @param  list<TerminalChat>  $chats
     * @param  string  $timeZone
     * @param  Option<string>  $program
     * @return list<TerminalMenuItemData>
     */
    private function itemsOf(array $chats, string $timeZone, Option $program = new None()): array
    {
        $agents = $this->chatAgents->agentsOf($chats);
        $selections = $this->chatAgents->selectionsOf($agents);
        $inboxIds = array_map(self::inboxIdOf(...), $chats);
        $inboxes = $this->inboxes->findMany($inboxIds);
        $items = [];

        foreach ($chats as $chat) {
            $selection = $selections[$chat->agent_actor_id];

            if (self::isShownFor($program, $selection)) {
                $items[] = self::itemOf($chat, $inboxes[$chat->inbox_id], $timeZone);
            }
        }

        return $items;
    }

    /**
     * Whether a conversation on the selection's program shows for the program requested; all show when none was.
     *
     * @param  Option<string>  $program
     * @param  StartSelection  $selection
     * @return bool
     */
    private static function isShownFor(Option $program, StartSelection $selection): bool
    {
        return $program->isEmpty() || $program->isSameAs($selection->program);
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
    private static function itemOf(TerminalChat $chat, InboxResource $inbox, string $timeZone): TerminalMenuItemData
    {
        $line = self::lineOf($chat, $timeZone);
        $item = TerminalMenuItemData::withoutAddress($chat->id, $inbox->label, Icon::Terminal)->withDetail($line);

        return $item->onSelect(new ContinueChat($chat->id));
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
}
