<?php

declare(strict_types=1);

namespace Domain\Problems\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one change of the problems console was: a problem opened, its details changed, it was fixed or cleared, it was
 * handed to an agent, or an owner's preferences changed.
 *
 * @deprecated
 */
#[TypeScript]
enum ProblemTransitionType: string
{
    case New = 'new';
    case Changed = 'changed';
    case Fixed = 'fixed';
    case Cleared = 'cleared';
    case HandedOff = 'handed-off';
    case Preferences = 'preferences';

    /**
     * Whether the change is one the pill announces; the others only advance the console's revision.
     */
    public function isAnnounced(): bool
    {
        return match ($this) {
            self::New, self::Fixed, self::Cleared => true,
            self::Changed, self::HandedOff, self::Preferences => false,
        };
    }
}
