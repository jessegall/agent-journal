<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Queries;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\PostgresConnection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

/**
 * Estimates a statement's work on PostgreSQL without running it or retaining its bindings.
 */
final readonly class SlowQueryPlan
{
    private const int LEAST_COST = 100;

    /**
     * Whether PostgreSQL can plan the single statement in a separate request.
     */
    public static function canExplain(string $statement): bool
    {
        return ! str_contains($statement, ';')
            && preg_match('/^\s*(?:select|with|insert|update|delete)\b/i', $statement) === 1;
    }

    /**
     * Whether the planner estimates substantial work for this statement.
     */
    public function isExpensive(ConnectionInterface $database, string $statement): bool
    {
        if (! self::canExplain($statement) || ! $database instanceof PostgresConnection) {
            return false;
        }

        $sql = self::numberedParameters($statement);

        try {
            $row = $database->selectOne("EXPLAIN (GENERIC_PLAN TRUE) {$sql}");
        } catch (QueryException) {
            return false;
        }

        $plan = (string) array_first((array) $row);

        return (float) Str::match('/cost=[\d.]+?\.\.([\d.]+)/', $plan) >= self::LEAST_COST;
    }

    /**
     * Numbers PDO parameters without replacing question marks in quoted text or escaped operators.
     */
    private static function numberedParameters(string $statement): string
    {
        $parameter = 0;

        $tokens = <<<'PATTERN'
            ~'(?:[^']|'')*'|"(?:[^"]|"")*"|\?\?|\?~
            PATTERN;

        return (string) preg_replace_callback($tokens, static function (array $token) use (&$parameter): string {
            if ($token[0] === '?') {
                return '$'.++$parameter;
            }

            return $token[0];
        }, $statement);
    }
}
