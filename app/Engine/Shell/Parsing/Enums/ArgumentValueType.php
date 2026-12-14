<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a value of a shell argument is.
 */
enum ArgumentValueType: string
{
    use ComparesSelf;
    case Literal = 'literal';
    case Escape = 'escape';
    case SingleQuoted = 'single_quoted';
    case DoubleQuoted = 'double_quoted';
    case Parameter = 'parameter';
    case Arithmetic = 'arithmetic';
    case CommandSubstitution = 'command_substitution';
    case ProcessSubstitution = 'process_substitution';

    /**
     * Whether the value runs commands of its own, which are read as segments of the line.
     */
    public function isSubstitution(): bool
    {
        return $this === self::CommandSubstitution || $this === self::ProcessSubstitution;
    }

    /**
     * Whether the value's text is only known when the line runs.
     */
    public function isExpansion(): bool
    {
        return $this === self::Parameter || $this === self::Arithmetic || $this->isSubstitution();
    }

    /**
     * Whether the value is quoted, which makes a here document delimiter quoted.
     */
    public function isQuoting(): bool
    {
        return $this === self::Escape || $this === self::SingleQuoted || $this === self::DoubleQuoted;
    }
}
