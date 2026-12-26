<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a segment of a shell line does, in the order a line's actions are listed.
 */
enum Action: string
{
    use ComparesSelf;
    case Read = 'read';
    case Write = 'write';
    case Edit = 'edit';
    case Delete = 'delete';
    case Network = 'network';
    case ProcessControl = 'process_control';
    case Elevate = 'elevate';
    case VersionControl = 'version_control';
    case PackageInstall = 'package_install';
    case Verification = 'verification';
    case Build = 'build';
}
