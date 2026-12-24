<?php

declare(strict_types=1);

namespace App\Engine\Docker\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a volume the journal makes for itself is for; a domain names the purposes of its own volumes.
 */
enum VolumePurpose: string
{
    use ComparesSelf;
    case Scratch = 'scratch';
    case Temporary = 'temporary';
    case DiskProbe = 'disk-probe';
}
