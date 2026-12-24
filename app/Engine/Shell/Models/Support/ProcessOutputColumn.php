<?php

declare(strict_types=1);

namespace App\Engine\Shell\Models\Support;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Support\Facades\DB;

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
     */
    public static function end(): Expression
    {
        return DB::raw('right(output, 32768) as output');
    }

    /**
     * The output column left empty, for a list that shows no output.
     */
    public static function none(): Expression
    {
        return DB::raw('null as output');
    }
}
