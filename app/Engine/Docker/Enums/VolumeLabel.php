<?php

declare(strict_types=1);

namespace App\Engine\Docker\Enums;

/**
 * The labels that say whose volume it is.
 */
enum VolumeLabel: string
{
    case Installation = 'journal.installation';
    case Storage = 'journal.storage';
    case Generation = 'journal.generation';
    case Purpose = 'journal.purpose';
}
