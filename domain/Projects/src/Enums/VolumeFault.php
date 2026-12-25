<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why a volume is unused: a copy that holds work, a volume left after work that can be made again, or one the journal does
 * not recognise.
 */
enum VolumeFault: string
{
    use ComparesSelf;
    case NotRecorded = 'not-recorded';
    case WrongLabels = 'other-labels';
    case NotCurrent = 'not-current';
    case LeftAfterWork = 'left-after-work';
    case AgentDeleted = 'agent-deleted';
    case OtherJournal = 'other-journal';

    /**
     * The words the list says it with.
     */
    public function label(): string
    {
        return match ($this) {
            self::NotRecorded => __('projects.volume_fault.label.not_recorded'),
            self::WrongLabels => __('projects.volume_fault.label.other_labels'),
            self::NotCurrent => __('projects.volume_fault.label.not_current'),
            self::LeftAfterWork => __('projects.volume_fault.label.left_after_work'),
            self::AgentDeleted => __('projects.volume_fault.label.agent_deleted'),
            self::OtherJournal => __('projects.volume_fault.label.other_journal'),
        };
    }
}
