<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why a disposable agent gave no usable answer, as the log names it.
 */
enum PromptFailure: string
{
    use ComparesSelf;

    case CutOff = 'cut_off';
    case Failed = 'failed';
    case NoAnswer = 'no_answer';
    case InvalidAnswer = 'invalid_answer';
    case TimedOut = 'timed_out';
    case ContainerFailed = 'container_failed';
    case SignInRefused = 'sign_in_refused';
}
