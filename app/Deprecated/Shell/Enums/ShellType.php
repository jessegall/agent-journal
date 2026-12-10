<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

use App\Deprecated\Shell\Enums\OutputRequirement;
/**
 * What a command segment is, as the parser knows it: a test run or a build must run through a command alias.
 *
 * @deprecated
 */
enum ShellType: string
{
    case Ordinary = 'ordinary';
    case Verification = 'verification';
    case Build = 'build';
    case Unknown = 'unknown';

    /**
     * The purpose as a user reads it; verification is shown as Tests and checks.
     */
    public function label(): string
    {
        return match ($this) {
            self::Ordinary => 'Ordinary',
            self::Verification => 'Tests and checks',
            self::Build => 'Build',
            self::Unknown => 'Unknown',
        };
    }

    /**
     * How much output a segment of this purpose must keep: tests, checks and builds keep it whole.
     */
    public function outputRequirement(): OutputRequirement
    {
        return match ($this) {
            self::Verification, self::Build => OutputRequirement::Full,
            self::Ordinary, self::Unknown => OutputRequirement::Ordinary,
        };
    }
}
