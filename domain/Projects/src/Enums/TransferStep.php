<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a transfer shows its user now: the files being compared, the files to choose, the files being moved, done, or
 * failed.
 */
enum TransferStep: string
{
    use ComparesSelf;

    case Comparing = 'comparing';
    case Choosing = 'choosing';
    case Moving = 'moving';
    case Completed = 'completed';
    case Failed = 'failed';

    /**
     * The step of a transfer in this status.
     */
    public static function of(ProjectTransferStatus $status): self
    {
        return match ($status) {
            ProjectTransferStatus::Previewing => self::Comparing,
            ProjectTransferStatus::Previewed => self::Choosing,
            ProjectTransferStatus::Sending, ProjectTransferStatus::Ready => self::Moving,
            ProjectTransferStatus::Completed => self::Completed,
            ProjectTransferStatus::Failed, ProjectTransferStatus::Incomplete => self::Failed,
        };
    }

    /**
     * Whether the journal works on the transfer now, so a screen showing it reads it again soon.
     */
    public function isWorking(): bool
    {
        return $this->isOneOf(self::Comparing, self::Moving);
    }
}
