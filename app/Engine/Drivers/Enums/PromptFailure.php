<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

/**
 * Why a disposable agent gave no usable answer, as the log names it.
 */
enum PromptFailure: string
{
    case CutOff = 'cut_off';
    case Failed = 'failed';
    case NoAnswer = 'no_answer';
    case InvalidAnswer = 'invalid_answer';
    case TimedOut = 'timed_out';
    case ContainerFailed = 'container_failed';
}
