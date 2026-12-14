<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a redirect points at: inline text, a dynamic target, a harmless endpoint, a device or a file.
 */
enum RedirectTarget: string
{
    use ComparesSelf;
    case HereText = 'here_text';
    case Dynamic = 'dynamic';
    case Harmless = 'harmless';
    case NetworkDevice = 'network_device';
    case UnknownDevice = 'unknown_device';
    case File = 'file';
}
