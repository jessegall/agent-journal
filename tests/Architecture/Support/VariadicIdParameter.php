<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;

/**
 * Whether a method's parameter of ids takes them the one allowed way: variadic array|string, so a caller passes one id,
 * a list, or several of both, and the method flattens them.
 */
final readonly class VariadicIdParameter
{
    /**
     * The types an id list is declared with that the rule moves to variadic array|string.
     */
    private const array LIST_TYPES = [
        'array',
        'iterable',
        '?array',
        'array|string',
        'string|array',
        'string|iterable',
        'iterable|string',
        'array|null',
        'null|array',
    ];

    /**
     * The types a variadic id parameter may carry.
     */
    private const array VARIADIC_TYPES = [
        'array|string',
        'string|array',
        'string|iterable',
        'iterable|string',
    ];

    /**
     * Each parameter of ids the method declares the wrong way; none for a constructor, and none for a method that takes
     * two lists of ids, since only one parameter can be variadic.
     *
     * @param  Stmt\ClassMethod|Stmt\Function_  $method
     * @return list<Param>
     */
    public static function faultsOf(Stmt\ClassMethod|Stmt\Function_ $method): array
    {
        $idLists = array_filter($method->params, self::isIdList(...));
        $isExempt = $method->name->toString() === '__construct' || count($idLists) > 1;

        if ($isExempt) {
            return [];
        }

        return array_values(array_filter($method->params, self::isFault(...)));
    }

    /**
     * The parameter's name, without its dollar sign.
     */
    public static function nameOf(Param $parameter): string
    {
        $variable = $parameter->var;

        if ($variable instanceof Variable && is_string($variable->name)) {
            return $variable->name;
        }

        return '';
    }

    /**
     * The parameter's declared type as written, such as array or string|iterable; empty when it has none.
     */
    public static function typeOf(Param $parameter): string
    {
        $type = $parameter->type;

        return match (true) {
            $type instanceof Node\NullableType => '?'.self::nameOfType($type->type),
            $type instanceof Node\UnionType => implode('|', array_map(self::nameOfType(...), $type->types)),
            $type instanceof Node\Identifier, $type instanceof Node\Name => self::nameOfType($type),
            default => '',
        };
    }

    /**
     * @param  Param  $parameter
     * @return bool
     */
    private static function isFault(Param $parameter): bool
    {
        if (! self::isIdList($parameter)) {
            return false;
        }

        $type = self::typeOf($parameter);

        if ($parameter->variadic) {
            return ! in_array($type, self::VARIADIC_TYPES, true);
        }

        return in_array($type, self::LIST_TYPES, true);
    }

    /**
     * @param  Param  $parameter
     * @return bool
     */
    private static function isIdList(Param $parameter): bool
    {
        $name = self::nameOf($parameter);

        return $name === 'ids' || str_ends_with($name, 'Ids');
    }

    /**
     * @param  Node  $type
     * @return string
     */
    private static function nameOfType(Node $type): string
    {
        if ($type instanceof Node\Identifier || $type instanceof Node\Name) {
            return $type->toString();
        }

        return '';
    }
}
