<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Validators\Data\HandBuiltValueValidator;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Reads the calls that build a value class from an array whose keys the code writes itself.
 */
final class KeyedBuildReader
{
    /**
     * The calls of from() with one array of text keys.
     *
     * @param  array<Node>  $statements
     * @return list<StaticCall>
     */
    public static function buildsIn(array $statements): array
    {
        $builds = [];

        foreach (NodeIndex::findInstanceOf($statements, StaticCall::class) as $call) {
            $isFrom = $call->class instanceof Name && $call->name instanceof Identifier && $call->name->toString() === 'from';

            if ($isFrom && self::valuesOf($call) !== []) {
                $builds[] = $call;
            }
        }

        return $builds;
    }

    /**
     * The class the call builds; the class around the call for self and static.
     */
    public static function classOf(StaticCall $build): string
    {
        /**
         * @var Name $class
         */
        $class = $build->class;

        if (in_array($class->toLowerString(), ['self', 'static'], true)) {
            return HandBuiltValueValidator::classAround($build);
        }

        return $class->getAttribute('resolvedName', $class)->toString();
    }

    /**
     * The values of the array the call is given, by their keys; empty when it is given anything else, or an array with a
     * key that is no text.
     *
     * @param  StaticCall  $build
     * @return array<string, Node\Expr>
     */
    public static function valuesOf(StaticCall $build): array
    {
        $argument = $build->args[0] ?? null;

        if (count($build->args) !== 1 || ! $argument instanceof Arg || ! $argument->value instanceof Array_) {
            return [];
        }

        $values = [];

        foreach ($argument->value->items as $item) {
            if ($item->unpack || ! $item->key instanceof String_) {
                return [];
            }

            $values[$item->key->value] = $item->value;
        }

        return $values;
    }
}
