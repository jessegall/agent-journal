<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\Sections\MenuNoticeData;

/**
 * A notice the start screen shows on top, named by the terminal that requests the screen again.
 */
enum StartNotice: string
{
    use ComparesSelf;

    case NotRegistered = 'not-registered';
    case Changed = 'changed';
    case Refused = 'refused';

    /**
     * The notice as the screen shows it, with its title, its text and its colour: Danger for a start that failed, Warning
     * for choices that changed.
     */
    public function notice(): MenuNoticeData
    {
        $title = match ($this) {
            self::NotRegistered => __('terminals.menus.start.not_registered.title'),
            self::Changed => __('terminals.menus.start.changed.title'),
            self::Refused => __('terminals.menus.start.refused.title'),
        };

        $text = match ($this) {
            self::NotRegistered => __('terminals.menus.start.not_registered.text'),
            self::Changed => __('terminals.menus.start.changed.text'),
            self::Refused => __('terminals.menus.start.refused.text'),
        };

        $role = match ($this) {
            self::NotRegistered, self::Refused => MenuRole::Danger,
            self::Changed => MenuRole::Warning,
        };

        return Menu::notice(PageNoticeData::of(Icon::Terminal, $title, $text), $role);
    }
}
