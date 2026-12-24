<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why a terminal did not take the newer files, or did not start again on them.
 */
enum UpdateFailure: string
{
    use ComparesSelf;

    case Unreached = 'unreached';
    case Damaged = 'damaged';
    case Unwritten = 'unwritten';
    case Refused = 'refused';
    case Unstarted = 'unstarted';

    /**
     * Its words in the chat.
     */
    public function label(): string
    {
        return match ($this) {
            self::Unreached => __('terminals.update_failure.unreached'),
            self::Damaged => __('terminals.update_failure.damaged'),
            self::Unwritten => __('terminals.update_failure.unwritten'),
            self::Refused => __('terminals.update_failure.refused'),
            self::Unstarted => __('terminals.update_failure.unstarted'),
        };
    }
}
