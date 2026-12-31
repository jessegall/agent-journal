<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

/**
 * Why the work of a child agent stands stopped, as its status says it.
 */
enum StoppedBecause: string
{
    case NoReport = 'no_report';
    case ParentStopped = 'parent_stopped';
    case CutOff = 'cut_off';

    /**
     * The few words that name the reason.
     */
    public function words(): string
    {
        return match ($this) {
            self::NoReport => __('agents.work_status.reason.no_report'),
            self::ParentStopped => __('agents.work_status.reason.parent_stopped'),
            self::CutOff => __('agents.work_status.reason.cut_off'),
        };
    }
}
