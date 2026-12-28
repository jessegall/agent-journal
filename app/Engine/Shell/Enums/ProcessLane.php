<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a process runs or waits: the slot for a short one, the slots of the limit, beside both, or on another machine.
 */
enum ProcessLane: string
{
    use ComparesSelf;

    case Short = 'short';
    case Long = 'long';
    case Outside = 'outside';
    case Elsewhere = 'elsewhere';

    /**
     * The lane in two words.
     */
    public function label(): string
    {
        return match ($this) {
            self::Short => __('core.process.lanes.short'),
            self::Long => __('core.process.lanes.long'),
            self::Outside => __('core.process.lanes.outside'),
            self::Elsewhere => __('core.process.lanes.elsewhere'),
        };
    }
}
