<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether the driver skips its permission questions: on first, as on is recommended and starts every chat.
 */
enum PermissionSkip: string
{
    use ComparesSelf;

    case On = 'on';
    case Off = 'off';

    /**
     * Its words.
     */
    public function label(): string
    {
        return match ($this) {
            self::On => __('terminals.menus.start.skip_on'),
            self::Off => __('terminals.menus.start.skip_off'),
        };
    }
}
