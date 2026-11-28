<?php

declare(strict_types=1);

namespace App\Problems\Enums;

/**
 * Who started a repair: the owner pressing Fix, or the journal on its setting or an auto-fix rule.
 */
enum ProblemRepairTrigger: string
{
    case Owner = 'owner';
    case Automatic = 'automatic';
}
