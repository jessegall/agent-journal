<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Shell\ProcessReader;
use App\Enums\Icon;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Http\Menus\Actions\SetExpandedMenuActionData;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Str;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The menu of one line in a chat's terminal: Expand or Collapse, then Copy command with the command alone; none for a
 * line in a chat the viewer is not shown.
 */
final readonly class TerminalCommandMenu implements ContextMenu, LazyMenu
{
    public const string KEY = 'chat.command';

    /**
     * The kinds of tool call the terminal shows.
     */
    public const array TOOL_TYPES = [
        ToolType::Shell,
        ToolType::Read,
    ];

    public function __construct(private InboxesApi $inboxes, private DriverRunStore $runs, private ProcessReader $processes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        $inboxId = Str::before($request->subject, ':');
        $lineKey = Str::after($request->subject, ':');
        $inbox = $this->inboxes->shownInboxOf($request->actor, $inboxId);

        return $inbox->flatMap(fn (Inbox $shown): Option => $this->lineOf(InboxSubject::of($shown->id), $lineKey))
            ->map(static fn (ChatTerminalLineData $line): MenuData => self::ofLine($request->subject, $line));
    }

    /**
     * The mark of the menu of a line in the chat.
     */
    public static function markOf(string $inboxId, string $lineKey): string
    {
        return self::KEY.'/'.$inboxId.':'.$lineKey;
    }

    /**
     * The line the key names: a tool call of the chat's runs, else a process they started in the background.
     *
     * @param  string  $subject
     * @param  string  $lineKey
     * @return Option<ChatTerminalLineData>
     */
    private function lineOf(string $subject, string $lineKey): Option
    {
        foreach ($this->runs->toolCallOf($subject, self::TOOL_TYPES, $lineKey) as $call) {
            return new Some(ChatTerminalLineData::from($call));
        }

        foreach ($this->processes->backgroundProcessOf($subject, $lineKey) as $process) {
            return new Some(ChatTerminalLineData::from($process));
        }

        return None::create();
    }

    /**
     * The menu of the line.
     */
    private static function ofLine(string $subject, ChatTerminalLineData $line): MenuData
    {
        $expand = SetExpandedMenuActionData::from(['subject' => $subject, 'isExpanded' => true]);
        $collapse = SetExpandedMenuActionData::from(['subject' => $subject, 'isExpanded' => false]);
        $copy = CopyTextMenuActionData::from(['text' => $line->text]);

        return MenuData::forSubject(self::KEY, $subject, [
            MenuGroupData::items('line', [
                MenuItemData::action('expand', __('chat.terminal_command_menu.expand'), $expand)->whenCollapsed(),
                MenuItemData::action('collapse', __('chat.terminal_command_menu.collapse'), $collapse)->whenExpanded(),
            ]),
            MenuGroupData::items('clipboard', [
                MenuItemData::action('copy-command', __('chat.terminal_command_menu.copy_command'), $copy, Icon::Copy),
            ]),
        ]);
    }
}
