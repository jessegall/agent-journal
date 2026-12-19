<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\String_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * The names a PHP file declares inside its SQL strings and heredocs: column and table aliases are values, a function
 * it creates is an action, and the function's parameters and a query's named bindings are parameters.
 */
final class SqlNameReader
{
    /**
     * Words that start a SQL statement, one of which a string holds to be read as SQL.
     */
    private const string STATEMENT = '/^\s*(?:SELECT|WITH|INSERT|UPDATE|DELETE|CREATE)\b/i';

    /**
     * The query builder and connection methods whose string arguments are SQL, whatever word they start with.
     */
    private const array RAW_METHODS = [
        'havingRaw',
        'orderByRaw',
        'raw',
        'select',
        'selectOne',
        'selectRaw',
        'statement',
        'unprepared',
        'whereRaw',
    ];

    /**
     * A column or table alias after AS.
     */
    private const string ALIAS = '/\bAS\s+([a-z_][a-z0-9_]*)\b/i';

    /**
     * A table alias written without AS after the table it names.
     */
    private const string BARE_TABLE_ALIAS = '/\b(?:FROM|JOIN)\s+[a-z_][a-z0-9_.]*\s+([a-z_][a-z0-9_]*)\b/i';

    /**
     * A function the SQL creates, with its parameter list.
     */
    private const string FUNCTION = '/\bCREATE\s+(?:OR\s+REPLACE\s+)?FUNCTION\s+([a-z_][a-z0-9_]*)\s*\(([^)]*)\)/i';

    /**
     * A named binding such as :shape, never the second colon of a cast such as ::vector.
     */
    private const string BINDING = '/(?<![:\w]):([a-z_][a-z0-9_]*)\b/i';

    /**
     * The SQL words an alias pattern meets that are no names: types a cast names and the clauses after a table.
     */
    private const array KEYWORDS = [
        'bigint',
        'boolean',
        'bytea',
        'cross',
        'date',
        'double',
        'float',
        'full',
        'group',
        'having',
        'inner',
        'int',
        'integer',
        'interval',
        'join',
        'json',
        'jsonb',
        'lateral',
        'left',
        'limit',
        'numeric',
        'offset',
        'on',
        'order',
        'outer',
        'real',
        'right',
        'set',
        'smallint',
        'text',
        'timestamp',
        'timestamptz',
        'union',
        'using',
        'uuid',
        'values',
        'varchar',
        'vector',
        'where',
        'window',
    ];

    /**
     * Every name the file's SQL declares, placed at the line of the string that holds it.
     *
     * @param  string  $path
     * @param  array<Node>  $statements
     * @return list<DeclaredName>
     */
    public static function namesIn(string $path, array $statements): array
    {
        $strings = [
            ...NodeIndex::findInstanceOf($statements, String_::class),
            ...NodeIndex::findInstanceOf($statements, InterpolatedStringPart::class),
        ];

        $rawStrings = self::rawSqlStringsIn($statements);
        $names = [];

        foreach ($strings as $string) {
            $location = "{$path}:{$string->getStartLine()}";
            $isRaw = in_array($string, $rawStrings, true);

            array_push($names, ...self::namesOfSql($string->value, $location, $isRaw));
        }

        return $names;
    }

    /**
     * The strings handed straight to a method that takes SQL, such as selectRaw.
     *
     * @param  array<Node>  $statements
     * @return list<String_>
     */
    private static function rawSqlStringsIn(array $statements): array
    {
        $calls = [
            ...NodeIndex::findInstanceOf($statements, MethodCall::class),
            ...NodeIndex::findInstanceOf($statements, StaticCall::class),
        ];

        $strings = [];

        foreach ($calls as $call) {
            $isRawMethod = $call->name instanceof Identifier && in_array($call->name->toString(), self::RAW_METHODS, true);

            if (! $isRawMethod) {
                continue;
            }

            foreach ($call->getRawArgs() as $argument) {
                if ($argument instanceof Arg && $argument->value instanceof String_) {
                    $strings[] = $argument->value;
                }
            }
        }

        return $strings;
    }

    /**
     * The names one string declares, when it is SQL: a raw string always is, any other when a statement starts it.
     *
     * @param  string  $sql
     * @param  string  $location
     * @param  bool  $isRaw
     * @return list<DeclaredName>
     */
    private static function namesOfSql(string $sql, string $location, bool $isRaw): array
    {
        $isSql = $isRaw || preg_match(self::STATEMENT, $sql) === 1;

        if (! $isSql) {
            return [];
        }

        $names = [];

        foreach ([...self::matchesOf(self::ALIAS, $sql), ...self::matchesOf(self::BARE_TABLE_ALIAS, $sql)] as $alias) {
            $names[] = new DeclaredName('variable', $alias, $location);
        }

        preg_match_all(self::FUNCTION, $sql, $functions, PREG_SET_ORDER);

        foreach ($functions as [, $function, $parameters]) {
            $names[] = new DeclaredName('function', $function, $location, 'action');

            array_push($names, ...self::parametersOf($parameters, $location));
        }

        foreach (self::matchesOf(self::BINDING, $sql) as $binding) {
            $names[] = new DeclaredName('parameter', $binding, $location);
        }

        return $names;
    }

    /**
     * The parameters of a function's parameter list, each the first word of its part.
     *
     * @param  string  $parameters
     * @param  string  $location
     * @return list<DeclaredName>
     */
    private static function parametersOf(string $parameters, string $location): array
    {
        $names = [];

        foreach (explode(',', $parameters) as $parameter) {
            $words = preg_split('/\s+/', trim($parameter)) ?: [];
            $name = $words[0] ?? '';

            if (count($words) > 1 && preg_match('/^[a-z_][a-z0-9_]*$/i', $name) === 1) {
                $names[] = new DeclaredName('parameter', $name, $location);
            }
        }

        return $names;
    }

    /**
     * The first group of every match of the pattern, leaving out SQL keywords.
     *
     * @param  string  $pattern
     * @param  string  $sql
     * @return list<string>
     */
    private static function matchesOf(string $pattern, string $sql): array
    {
        preg_match_all($pattern, $sql, $matches);

        return array_values(array_filter($matches[1], self::isName(...)));
    }

    /**
     * Whether a matched word is a name rather than a SQL keyword.
     */
    private static function isName(string $word): bool
    {
        return ! in_array(strtolower($word), self::KEYWORDS, true);
    }
}
