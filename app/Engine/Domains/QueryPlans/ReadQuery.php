<?php

declare(strict_types=1);

namespace App\Engine\Domains\QueryPlans;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Str;

/**
 * Which queries read data, and the shape of each, which holds none of its values.
 */
final class ReadQuery
{
    /**
     * The catalogue and the list of migrations are read whole by design, so they are not explained.
     */
    private const array SYSTEM_LISTS = ['pg_', 'information_schema', '"migrations"'];

    /**
     * Whether the query reads records from a Postgres database.
     */
    public static function reads(QueryExecuted $query): bool
    {
        $sql = strtolower(ltrim($query->sql));

        return $query->connection->getDriverName() === 'pgsql'
            && (str_starts_with($sql, 'select') || str_starts_with($sql, 'with'))
            && ! Str::contains($sql, self::SYSTEM_LISTS);
    }

    /**
     * The query with the length of each list of values taken out, so a list of ten and one of two share a shape.
     */
    public static function shapeOf(string $sql): string
    {
        return preg_replace('/\?(?:,\s*\?)+/', '?', $sql);
    }

    /**
     * The shape of the query with the text and numbers written into it taken out too, so none of them is shown.
     */
    public static function maskedShapeOf(string $sql): string
    {
        $texts = (string) preg_replace("/'(?:[^']|'')*'/", '?', $sql);

        return self::shapeOf((string) preg_replace('/\b\d+(?:\.\d+)?\b/', '?', $texts));
    }
}
