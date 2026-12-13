<?php

declare(strict_types=1);

namespace App\Engine\Docker\Enums;

/**
 * What a volume the journal makes is for.
 */
enum VolumePurpose: string
{
    case Repository = 'repository';
    case SeparateCopy = 'separate-copy';
    case Scratch = 'scratch';
    case PrivateView = 'private-view';
    case DiskProbe = 'disk-probe';
    case RestoreTest = 'restore-test';
    case Restore = 'restore';
    case Move = 'move';
    case Previous = 'previous';
}
