<?php

declare(strict_types=1);

namespace App\Problems\Enums;

/**
 * What a problem is about: a host's link, a contained host gone quiet, a host on another release, or an installation
 * service the updater gave up on.
 */
enum ProblemType: string
{
    case HostLink = 'host-link';
    case HostQuiet = 'host-quiet';
    case HostRelease = 'host-release';
    case InstallationService = 'installation-service';
}
