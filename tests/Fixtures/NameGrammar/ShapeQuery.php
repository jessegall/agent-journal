<?php

declare(strict_types=1);

namespace Tests\Fixtures\NameGrammar;

/**
 * Finds the shape nearest to another, in SQL whose names the names check reads.
 */
final class ShapeQuery
{
    /**
     * The function that gives the nearest shape.
     */
    public function functionSql(): string
    {
        return <<<'SQL'
            CREATE OR REPLACE FUNCTION other_nearest(other_shape text, depth integer) RETURNS text AS $$
                SELECT s.shape AS asked FROM shell_shapes s WHERE s.depth = depth LIMIT 1
            $$ LANGUAGE sql
            SQL;
    }

    /**
     * The query that counts the shapes like the one asked for.
     */
    public function countSql(): string
    {
        return 'SELECT count(*) AS other_count FROM shell_shapes WHERE shape = :other_shape AND id::text <> :id';
    }

    /**
     * How many shapes each program holds, as a raw select of a query.
     */
    public function countsOf(object $query): object
    {
        return $query->selectRaw('program, count(*) as other_total');
    }
}
