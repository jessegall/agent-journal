<?php

declare(strict_types=1);

namespace App\Deprecated\Installation\Enums;

/**
 * What the updater's supervisor found wrong with an installation service: never started, stopped, unhealthy, or a
 * one-shot step that ended badly.
 *
 * @deprecated
 */
enum InstallationFaultCode: string
{
    case Missing = 'missing';
    case Stopped = 'stopped';
    case Unhealthy = 'unhealthy';
    case FailedStep = 'failed-step';
}
