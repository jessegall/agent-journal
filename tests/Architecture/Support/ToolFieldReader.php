<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Reads the names of the fields a tool takes, which stand in its schema as text.
 */
final class ToolFieldReader
{
    private const string SCHEMA = 'schema';

    /**
     * The field each entry of a schema names.
     *
     * @param  string  $path
     * @param  array<Stmt>  $statements
     * @return list<DeclaredName>
     */
    public static function namesIn(string $path, array $statements): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($statements, ArrayItem::class) as $item) {
            if ($item->key instanceof String_ && self::isOfSchema($item->value)) {
                $names[] = new DeclaredName('tool field', $item->key->value, "{$path}:{$item->getStartLine()}");
            }
        }

        return $names;
    }

    /**
     * Whether the value is a chain of calls that starts at the schema a tool is given.
     */
    private static function isOfSchema(Expr $value): bool
    {
        if (! $value instanceof MethodCall) {
            return false;
        }

        while ($value instanceof MethodCall) {
            $value = $value->var;
        }

        return $value instanceof Variable && $value->name === self::SCHEMA;
    }
}
