<?php

declare(strict_types=1);

namespace Domain\Problems\Enums;

/**
 * What a problem is about: a host's link, a contained host gone quiet, a host on another release, or an installation
 * service the updater gave up on.
 */
enum ProblemType: string
{
    case InstallationService = 'installation-service';
}
