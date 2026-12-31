<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\StateTone;

/**
 * What the last inspection found of a storage.
 */
enum ProjectStorageStatus: string
{
    use ComparesSelf;
    case NotChecked = 'not-checked';
    case Ready = 'ready';
    case Missing = 'missing';
    case Changed = 'changed';
    case WaitingForAccess = 'waiting-for-access';
    case Refused = 'refused';
    case Unlinking = 'unlinking';
    case WaitingForFiles = 'waiting-for-files';
    case Deleting = 'deleting';
    case Failed = 'failed';

    /**
     * The words the project's reader says it with.
     */
    public function label(): string
    {
        return match ($this) {
            self::NotChecked => __('projects.storage_status.label.not_checked'),
            self::Ready => __('projects.storage_status.label.ready'),
            self::Missing => __('projects.storage_status.label.missing'),
            self::Changed => __('projects.storage_status.label.changed'),
            self::WaitingForAccess => __('projects.storage_status.label.waiting_for_access'),
            self::Refused => __('projects.storage_status.label.refused'),
            self::Unlinking => __('projects.storage_status.label.unlinking'),
            self::WaitingForFiles => __('projects.storage_status.label.waiting_for_files'),
            self::Deleting => __('projects.storage_status.label.deleting'),
            self::Failed => __('projects.storage_status.label.failed'),
        };
    }

    /**
     * The colour of the state: good for files in use, danger for those that failed or must be given again, else waiting.
     */
    public function tone(): StateTone
    {
        return match (true) {
            $this->is(self::Ready) => StateTone::Good,
            $this->isReconnectable(), $this->is(self::Failed) => StateTone::Danger,
            default => StateTone::Waiting,
        };
    }

    /**
     * Whether the owner may give the folder again: after it went missing, changed or was refused.
     */
    public function isReconnectable(): bool
    {
        return in_array($this, [self::Missing, self::Changed, self::Refused], true);
    }
}
