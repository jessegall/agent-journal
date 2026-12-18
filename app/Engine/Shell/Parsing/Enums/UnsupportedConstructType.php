<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\Option;

/**
 * A shell construct the journal does not split into segments.
 */
enum UnsupportedConstructType: string
{
    use ComparesSelf;
    case Loop = 'loop';
    case Conditional = 'conditional';
    case Case = 'case';
    case ArithmeticCommand = 'arithmetic_command';
    case Function = 'function';

    /**
     * The construct each opening keyword starts.
     */
    private const array OPENERS = [
        'for' => self::Loop,
        'while' => self::Loop,
        'until' => self::Loop,
        'select' => self::Loop,
        'if' => self::Conditional,
        'case' => self::Case,
        'function' => self::Function,
    ];

    /**
     * Whether the construct ends at a closing keyword, as a loop, a conditional and a case do.
     */
    public function hasCloser(): bool
    {
        return $this === self::Loop || $this === self::Conditional || $this === self::Case;
    }

    /**
     * The construct a keyword in command position opens, or none.
     *
     * @param  string  $keyword
     * @return Option<self>
     */
    public static function openedBy(string $keyword): Option
    {
        $type = self::OPENERS[$keyword] ?? null;

        return Option::fromValue($type);
    }
}
