<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Enums;

/**
 * What a fetch of an admitted run found: a run to start now, or one that started before and runs nothing again.
 *
 * @deprecated
 */
enum AdmissionStatus: string
{
    case ToRun = 'to_run';
    case AlreadyStarted = 'already_started';
}
