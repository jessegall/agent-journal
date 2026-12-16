<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;

/**
 * A notice the start screen shows on top, named by the terminal that asks for the screen again.
 */
enum StartNotice: string
{
    use ComparesSelf;

    case NotRegistered = 'not-registered';
    case Changed = 'changed';
    case Refused = 'refused';

    /**
     * The notice as the screen shows it, with its title and its text.
     */
    public function notice(): PageNoticeData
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

        return PageNoticeData::of(Icon::Terminal, $title, $text);
    }
}
