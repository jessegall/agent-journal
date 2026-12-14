<?php

declare(strict_types=1);

namespace App\Engine\Docker\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a volume the journal makes is for.
 */
enum VolumePurpose: string
{
    use ComparesSelf;
    case Repository = 'repository';
    case SeparateCopy = 'separate-copy';
    case Scratch = 'scratch';
    case PrivateView = 'private-view';
    case DiskProbe = 'disk-probe';
    case RestoreTest = 'restore-test';
    case Restore = 'restore';
    case Move = 'move';
    case Previous = 'previous';

    /**
     * Whether a volume of this purpose holds only what the journal makes again whenever it needs it.
     */
    public function isRemakeable(): bool
    {
        return match ($this) {
            self::RestoreTest, self::DiskProbe => true,
            default => false,
        };
    }
}
