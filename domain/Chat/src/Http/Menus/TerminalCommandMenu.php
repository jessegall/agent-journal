<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Shell\ProcessReader;
use App\Enums\Icon;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Http\Menus\Actions\SetExpandedMenuActionData;
use Domain\Core\Inboxes\InboxesApi;
use Override;

/**
 * The menu of one line in a chat's terminal: Expand or Collapse, then Copy command with the command alone; none for a
 * line in a chat the viewer is not shown.
 *
 * @extends ChatItemMenu<ChatTerminalLineData>
 */
final readonly class TerminalCommandMenu extends ChatItemMenu
{
    /**
     * The key.
     */
    public const string KEY = 'chat.command';

    /**
     * The kinds of tool call the terminal shows.
     */
    public const array TOOL_TYPES = [ToolType::Shell, ToolType::Read];

    public function __construct(InboxesApi $inboxes, private DriverRunStore $runs, private ProcessReader $processes)
    {
        parent::__construct($inboxes);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }

    /**
     * The line the key names: a tool call of the chat's runs, else a process they started in the background.
     *
     * @param  string  $chatSubject
     * @param  string  $itemKey
     * @return Option<ChatTerminalLineData>
     */
    #[Override]
    protected function itemOf(string $chatSubject, string $itemKey): Option
    {
        foreach ($this->runs->toolCallOf($chatSubject, self::TOOL_TYPES, $itemKey) as $call) {
            return new Some(ChatTerminalLineData::from($call));
        }

        foreach ($this->processes->backgroundProcessOf($chatSubject, $itemKey) as $process) {
            return new Some(ChatTerminalLineData::from($process));
        }

        return None::create();
    }

    /**
     * The menu of the line.
     *
     * @param  string  $subject
     * @param  ChatTerminalLineData  $line
     * @return MenuData
     */
    #[Override]
    protected function menuOf(string $subject, object $line): MenuData
    {
        $expand = SetExpandedMenuActionData::from([
            'subject' => $subject,
            'isExpanded' => true,
        ]);

        $collapse = SetExpandedMenuActionData::from([
            'subject' => $subject,
            'isExpanded' => false,
        ]);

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
