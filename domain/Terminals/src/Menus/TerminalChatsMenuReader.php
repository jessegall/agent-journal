<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Carbon;

/**
 * Reads the earlier conversations screen of a folder's owner in its project, and what a conversation runs on.
 */
final readonly class TerminalChatsMenuReader
{
    public function __construct(private SettingsMenuReader $settings, private AccountProviderRegistry $providers) {}

    /**
     * The screen of the owner's conversations in the project, newest first.
     */
    public function chatsMenuOf(Project $project): TerminalChatsMenu
    {
        $chats = TerminalChat::query()
            ->ofProject($project->id)
            ->ofOwner($project->actor_id)
            ->latestUsedFirst()
            ->get()
            ->all();

        $chatItems = array_map($this->itemOf(...), $chats);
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
    private function itemOf(TerminalChat $chat): ListPageItemData
    {
        $name = $this->settings->agentOfChat($chat)->name;
        $line = self::lineOf($chat);

        return ListPageItemData::of($chat->id, $name, Icon::Terminal, '')->withLine($line);
    }

    /**
     * That another terminal has the conversation open, or else when it was last used.
     */
    private static function lineOf(TerminalChat $chat): string
    {
        if ($chat->is_connected) {
            return __('terminals.menus.chats.open_elsewhere');
        }

        return self::timeOf($chat->updated_at);
    }

    /**
     * When a conversation was last used, such as Yesterday, 16:42 or Monday, 09:14.
     */
    private static function timeOf(Carbon|null $time = null): string
    {
        $usedAt = $time ?? now();
        $clock = $usedAt->format('H:i');

        return match (true) {
            $usedAt->isToday() => __('terminals.menus.chats.today', ['time' => $clock]),
            $usedAt->isYesterday() => __('terminals.menus.chats.yesterday', ['time' => $clock]),
            $usedAt->greaterThan(now()->subWeek()) => "{$usedAt->format('l')}, {$clock}",
            default => "{$usedAt->format('j M')}, {$clock}",
        };
    }
}
