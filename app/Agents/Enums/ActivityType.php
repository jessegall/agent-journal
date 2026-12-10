<?php

declare(strict_types=1);

namespace App\Agents\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent did: read a file, ran a command, edited a file, started or finished a subagent, or posted a message.
 *
 * @deprecated
 */
#[TypeScript]
enum ActivityType: string
{
    case Read = 'read';
    case Ran = 'ran';
    case Edited = 'edited';
    case Posted = 'posted';
    case Narrated = 'narrated';

    /**
     * The kit icon the Activity window draws beside the entry.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Read => 'file',
            self::Ran => 'term',
            self::Edited => 'pencil',
            self::Posted, self::Narrated => 'speech',
        };
    }

    /**
     * The word the entry starts with.
     */
    public function verb(): string
    {
        return match ($this) {
            self::Read => 'Read',
            self::Ran => 'Ran',
            self::Edited => 'Edited',
            self::Posted => 'Posted',
            self::Narrated => 'Narrated',
        };
    }

    public function defaultLevel(): ActivityLevel
    {
        return match ($this) {
            self::Read => ActivityLevel::Detail,
            self::Ran, self::Edited, self::Narrated => ActivityLevel::Panel,
            self::Posted => ActivityLevel::Notable,
        };
    }
}
