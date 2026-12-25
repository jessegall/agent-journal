<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Enums\Icon;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Http\Menus\Actions\SetExpandedMenuActionData;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\ChatTerminalReader;
use Override;

/**
 * The menu of one line in a chat's terminal: Expand or Collapse, then Copy command with the command alone; none for a
 * line in a chat the viewer is not shown.
 *
 * @extends ChatItemMenu<ChatTerminalLineData>
 */
#[ContextMenu(self::KEY)]
final readonly class TerminalCommandMenu extends ChatItemMenu
{
    public const string KEY = 'chat.command';

    public function __construct(ChatPolicy $policy, private DriverRunStore $runs, private ProcessReader $processes)
    {
        parent::__construct($policy);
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
        $filters = DriverRunFilters::bySubjects($chatSubject);
        $call = $this->runs->toolCallOf($filters, ChatTerminalReader::TOOL_TYPES, $itemKey);
        $process = $this->processes->backgroundProcessOf($chatSubject, $itemKey);

        $started = $call->orElse($process);

        if ($started->isEmpty()) {
            return None::create();
        }

        $line = ChatTerminalLineData::from($started->get());

        return new Some($line);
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

        $collapse = SetExpandedMenuActionData::from(['subject' => $subject]);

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
