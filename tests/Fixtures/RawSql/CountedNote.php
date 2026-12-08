<?php

declare(strict_types=1);

namespace Tests\Fixtures\RawSql;

use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Counts notes with SQL written by hand, which the check finds, and through the builder, which it leaves alone.
 */
final class CountedNote
{
    private const string LONG_NOTES = <<<'SQL'
        length(body) > 200
        SQL;

    public function count(Builder $notes, Connection $connection, object $keywords): void
    {
        $notes->whereRaw(self::LONG_NOTES);
        $notes->selectRaw('count(*) as total');
        DB::raw('now()');
        $connection->statement("SET LOCAL lock_timeout = '5s'");
        $notes->where('body', '!=', '')->orderBy('id');
        $notes->select('body');
        $keywords->statement($notes);
        self::statement('CHECK');
    }

    /**
     * A keyword of a script language, named like a database statement: no SQL.
     */
    private static function statement(string $keyword): string
    {
        return $keyword;
    }
}
