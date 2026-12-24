<?php

declare(strict_types=1);

namespace App\Engine\Shell\Models\Support;

use Illuminate\Database\Query\Expression;

/**
 * The column of a process's output cut to its end, so a query never loads a long output whole.
 */
final readonly class ProcessOutputColumn
{
    /**
     * The most characters of an output a reader of its end gets.
     */
    public const int END_CHARACTER_LIMIT = 32768;

    /**
     * The output column as its last characters, never half of one.
     *
     * @return Expression<covariant literal-string>
     */
    public static function end(): Expression
    {
        return new Expression('right(output, 32768) as output');
    }

    /**
     * The output column left empty, for a list that shows no output.
     *
     * @return Expression<covariant literal-string>
     */
    public static function none(): Expression
    {
        return new Expression('null as output');
    }
}
