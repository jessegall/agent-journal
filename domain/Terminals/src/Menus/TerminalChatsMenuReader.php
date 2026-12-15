<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Menus\Actions\ContinueChat;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Carbon;
use PhpOption\Option;

/**
 * Reads the earlier conversations screen of a folder's owner in its project, and what a conversation runs on.
 */
final readonly class TerminalChatsMenuReader
{
    public function __construct(private SettingsMenuReader $settings, private AccountProviderRegistry $providers) {}

    /**
     * The screen of the owner's conversations in the project, newest first, with their times in the zone; only those on
     * the program when one is named.
     *
     * @param  Project  $project
     * @param  string  $timeZone
     * @param  Option<string>  $program
     * @return TerminalChatsMenu
     */
    public function chatsMenuOf(Project $project, string $timeZone, Option $program): TerminalChatsMenu
    {
        $allChats = TerminalChat::query()
            ->ofProject($project->id)
            ->ofOwner($project->actor_id)
            ->latestUsedFirst()
            ->get()
            ->all();

        $chats = $program->map(fn (string $key): array => $this->chatsOn($allChats, $key))->getOrElse($allChats);

        $chatItems = array_map(fn (TerminalChat $chat): ListPageItemData => $this->itemOf($chat, $timeZone), $chats);
        $items = array_values($chatItems);

        return new TerminalChatsMenu($project->name, $items);
    }

    /**
     * The program, account, model and effort the conversation's agent runs on.
     *
     * @param  TerminalChat  $chat
     * @return array<string, string>
     */
    public function valuesOf(TerminalChat $chat): array
    {
        $agent = $this->settings->agentOfChat($chat);

        return SettingsMenuReader::selectionOf($agent)->values();
    }

    /**
     * The conversations whose agent runs on the program of that key.
     *
     * @param  array<int, TerminalChat>  $chats
     * @param  string  $program
     * @return array<int, TerminalChat>
     */
    private function chatsOn(array $chats, string $program): array
    {
        return array_filter($chats, fn (TerminalChat $chat): bool => $this->runsOn($chat, $program));
    }

    /**
     * Whether the conversation's agent runs on the program of that key.
     */
    private function runsOn(TerminalChat $chat, string $program): bool
    {
        return $this->valuesOf($chat)['program'] === $program;
    }

    /**
     * The name of the program the conversation's agent runs on.
     */
    public function programLabelOf(TerminalChat $chat): string
    {
        $agent = $this->settings->agentOfChat($chat);
        $program = SettingsMenuReader::selectionOf($agent)->program;

        return $this->providers->of($program)->label();
    }

    /**
     * One conversation: its agent's name and when it was last used, or that another terminal has it open.
     */
    private function itemOf(TerminalChat $chat, string $timeZone): TerminalMenuItemData
    {
        $name = $this->settings->agentOfChat($chat)->name;
        $line = self::lineOf($chat, $timeZone);

        $item = TerminalMenuItemData::of($chat->id, $name, Icon::Terminal, '')->withDetail($line);

        return $item->onSelect(new ContinueChat($chat->id));
    }

    /**
     * That another terminal has the conversation open, or else when it was last used.
     */
    private static function lineOf(TerminalChat $chat, string $timeZone): string
    {
        if ($chat->is_connected) {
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
