<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\IconMark;
use App\Http\Enums\StateTone;

/**
 * Where a build of a profile's programs stands: waiting for a worker, installing, checking its programs, or ended
 * ready, ready with some optional tools refused, failed or interrupted.
 */
enum BuildStatus: string
{
    use ComparesSelf;

    case Queued = 'queued';
    case Building = 'building';
    case Checking = 'checking';
    case Ready = 'ready';
    case Partial = 'partial';
    case Failed = 'failed';
    case Interrupted = 'interrupted';

    /**
     * What an image of the status is called on a screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Queued => __('toolkits.states.queued'),
            self::Building, self::Checking => __('toolkits.states.building'),
            self::Ready => __('toolkits.states.ready'),
            self::Partial => __('toolkits.states.partial'),
            self::Failed => __('toolkits.states.failed'),
            self::Interrupted => __('toolkits.states.interrupted'),
        };
    }

    /**
     * The tone the status is shown in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Queued, self::Building, self::Checking => StateTone::Busy,
            self::Ready => StateTone::Good,
            self::Partial, self::Interrupted => StateTone::Warn,
            self::Failed => StateTone::Danger,
        };
    }

    /**
     * The mark on the image's icon in a list.
     */
    public function mark(): IconMark
    {
        return match ($this) {
            self::Queued, self::Building, self::Checking => IconMark::Busy,
            self::Ready => IconMark::Done,
            self::Partial, self::Interrupted => IconMark::Waiting,
            self::Failed => IconMark::Failed,
        };
    }
}
