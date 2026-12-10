<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

use App\Deprecated\Shell\Enums\ShellType;
/**
 * The group an agent puts a command no rule knows into: what kind of work running it is. A tool is an installed program
 * that does one known job; a script runs the project's own code.
 *
 * @deprecated
 */
enum ShellCommandGroup: string
{
    case Tool = 'tool';
    case Script = 'script';
    case Test = 'test';
    case Inspection = 'check';
    case Build = 'build';

    /**
     * The command purpose the group is a finer cut of.
     */
    public function purpose(): ShellType
    {
        return match ($this) {
            self::Tool, self::Script => ShellType::Ordinary,
            self::Test, self::Inspection => ShellType::Verification,
            self::Build => ShellType::Build,
        };
    }
}
