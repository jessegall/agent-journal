<?php

declare(strict_types=1);

namespace Domain\Demos\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why a demo could not run.
 */
enum DemoFailure: string
{
    use ComparesSelf;

    case NoAnswer = 'no_answer';
    case AppExited = 'app_exited';
    case MissingLimit = 'missing_limit';
    case ImageUnavailable = 'image_unavailable';
    case NoRoom = 'no_room';
}
