<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

/**
 * Whether a classification rule classifies commands with its active revision, or was retired by the owner.
 *
 * @deprecated
 */
enum ClassificationStatus: string
{
    case Active = 'active';
    case Retired = 'retired';
}
