<?php

declare(strict_types=1);

namespace Domain\Problems\Enums;

/**
 * The stable code of why a problem is open: its wording may change, the code does not.
 *
 * @deprecated
 */
enum ProblemReason: string
{
    case CallRefused = 'call-refused';
    case CallUnreachable = 'call-unreachable';
    case ContainedQuiet = 'contained-quiet';
    case ReleaseMismatch = 'release-mismatch';
    case Missing = 'missing';
    case Stopped = 'stopped';
    case Unhealthy = 'unhealthy';
    case FailedStep = 'failed-step';
    case BrowserError = 'browser-error';
}
