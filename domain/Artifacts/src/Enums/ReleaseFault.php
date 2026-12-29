<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why no frozen copy could be made of a version.
 */
enum ReleaseFault: string
{
    use ComparesSelf;

    case ScreenNotShown = 'screen_not_shown';
    case NotCertain = 'not_certain';
    case TooLarge = 'too_large';
    case NotMade = 'not_made';
    case NoRoom = 'no_room';

    /**
     * What the person reads.
     */
    public function label(): string
    {
        return __("artifacts.release.fault.{$this->value}");
    }
}
