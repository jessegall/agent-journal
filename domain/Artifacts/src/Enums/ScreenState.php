<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a still screen of a version stands.
 */
enum ScreenState: string
{
    use ComparesSelf;

    case Unmade = 'unmade';
    case Waiting = 'waiting';
    case Writing = 'writing';
    case Shown = 'shown';
    case NotShown = 'not_shown';
}
