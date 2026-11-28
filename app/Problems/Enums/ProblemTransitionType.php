<?php

declare(strict_types=1);

namespace App\Problems\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one change of the Problems console was: a problem opened, its details changed, a repair started, it was
 * fixed or cleared, a repair failed, it was handed to an agent, or an owner's preferences changed.
 */
#[TypeScript]
enum ProblemTransitionType: string
{
    case New = 'new';
    case Changed = 'changed';
    case Fixing = 'fixing';
    case Fixed = 'fixed';
    case Cleared = 'cleared';
    case Failed = 'failed';
    case HandedOff = 'handed-off';
    case Preferences = 'preferences';

    /**
     * Whether the change is one the pill announces; the others only advance the console's revision.
     */
    public function isAnnounced(): bool
    {
        return match ($this) {
            self::New, self::Fixing, self::Fixed, self::Cleared, self::Failed => true,
            self::Changed, self::HandedOff, self::Preferences => false,
        };
    }
}
