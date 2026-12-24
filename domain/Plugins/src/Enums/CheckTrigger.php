<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What started a check run: someone by hand, an agent's edits to files the check reads, which only advises, or the clock.
 */
enum CheckTrigger: string
{
    use ComparesSelf;

    case Manual = 'manual';
    case Edits = 'edits';
    case Schedule = 'schedule';

    /**
     * What started the run, in words.
     */
    public function label(): string
    {
        return match ($this) {
            self::Manual => __('plugins.runs.by_hand'),
            self::Edits => __('plugins.runs.after_edits'),
            self::Schedule => __('plugins.runs.on_schedule'),
        };
    }
}
