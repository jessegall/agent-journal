<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether an automation runs. Done and Needs you do not run until someone changes or switches it on again.
 */
enum AutomationStatus: string
{
    use ComparesSelf;

    case On = 'on';
    case Off = 'off';
    case NeedsYou = 'needs_you';
    case Done = 'done';

    /**
     * The words a user reads.
     */
    public function label(): string
    {
        return match ($this) {
            self::On => __('automation.status.on'),
            self::Off => __('automation.status.off'),
            self::NeedsYou => __('automation.status.needs_you'),
            self::Done => __('automation.status.done'),
        };
    }
}
