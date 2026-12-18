<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * The types the tree itself gives: of a value from its literal, its declared types and the class around it, with no
 * program asked.
 */
final class TreeTypeReader
{
    /**
     * What a place stands for in a message: its variable, or the ternary's value.
     *
     * @param  array<string, mixed>  $site
     * @param  int  $location
     * @return string
     */
    public static function unknownSegmentOf(array $site, int $location): string
    {
        $variable = $site['variables'][$location] ?? null;

        if ($variable === null) {
            return 'the value';
        }

        return "\${$variable}";
    }

    /**
     * The one type every assignment to the variable before the node gives it, when the method binds it nowhere else.
     */
    public static function assignedTypeOf(string $name, Stmt\ClassMethod $method, Node $at, Stmt\Class_|Stmt\Trait_|Stmt\Enum_ $class): string|null
    {
        $finder = new NodeFinder();
        $statements = $method->stmts ?? [];

        $assigns = $finder->findInstanceOf($statements, Expr\Assign::class);
        $bindings = $finder->find($statements, self::bindsVariable(?, $name));
        $types = [];

        foreach ($assigns as $assign) {
            if (! self::isVariableNamed($assign->var, $name)) {
                continue;
            }

            $isBefore = $assign->getEndFilePos() < $at->getStartFilePos();

            $types[] = $isBefore ? self::valueTypeOf($assign->expr, $class) : null;
        }

        $types = array_unique($types);

        if ($bindings === [] && count($types) === 1) {
            return $types[0];
        }

        return null;
    }

    /**
     * Whether the node gives a variable a value other than a plain assignment: a loop, a list, a reference, a
     * compound assignment, a catch, a global or a static.
     */
    public static function bindsVariable(Node $node, string $name): bool
    {
        $targets = match (true) {
            $node instanceof Stmt\Foreach_ => [
                $node->keyVar,
                $node->valueVar,
            ],
            $node instanceof Expr\AssignRef, $node instanceof Expr\AssignOp => [$node->var],
            $node instanceof Expr\Assign && ! $node->var instanceof Expr\Variable => [$node->var],
            $node instanceof Stmt\Catch_ => [$node->var],
            $node instanceof Stmt\Global_ => $node->vars,
            $node instanceof Stmt\Static_ => array_map(static fn (Stmt\StaticVar $static) => $static->var, $node->vars),
            default => [],
        };

        return array_any($targets, self::holdsVariable(?, $name));
    }

    /**
     * Whether the bound target is or holds the variable of that name.
     */
    private static function holdsVariable(Node|null $target, string $name): bool
    {
        return $target !== null && new NodeFinder()->findFirst([$target], self::isVariableNamed(?, $name)) !== null;
    }

    /**
     * @param  Node  $node
     * @param  string  $name
     * @return bool
     */
    public static function isVariableNamed(Node $node, string $name): bool
    {
        return $node instanceof Expr\Variable && $node->name === $name;
    }

    /**
     * The type a value has, told from the tree: a literal, a comparison, a new object, a variable, a typed property
     * or a method of the same class read through $this, and a ternary of two such values.
     */
    public static function valueTypeOf(Expr $value, Stmt\Class_|Stmt\Trait_|Stmt\Enum_ $class): string|null
    {
        return match (true) {
            $value instanceof Expr\ConstFetch => self::constantTypeOf($value),
            $value instanceof String_, $value instanceof Node\Scalar\InterpolatedString, $value instanceof BinaryOp\Concat => 'string',
            $value instanceof Node\Scalar\Int_ => 'int',
            $value instanceof Node\Scalar\Float_ => 'float',
            $value instanceof Expr\Array_ => 'array',
            $value instanceof Expr\Cast\String_ => 'string',
            $value instanceof Expr\Cast\Int_ => 'int',
            $value instanceof Expr\Cast\Double => 'float',
            $value instanceof Expr\Cast\Bool_, $value instanceof Expr\BooleanNot, $value instanceof Expr\Instanceof_,
            $value instanceof Expr\Isset_, $value instanceof Expr\Empty_, self::isComparison($value) => 'bool',
            $value instanceof Expr\New_ && $value->class instanceof Name => self::classNameOf($value->class, $class),
            $value instanceof Expr\Variable && is_string($value->name) => self::variableTypeOf($value->name, $value, $class),
            $value instanceof Expr\PropertyFetch => self::propertyTypeOf($value, $class),
            $value instanceof Expr\MethodCall, $value instanceof Expr\StaticCall => self::methodTypeOf($value, $class),
            $value instanceof Ternary && $value->if !== null => self::joinedTypeOf($value->if, $value->else, $class),
            default => null,
        };
    }

    /**
     * @param  Expr\ConstFetch  $constant
     * @return string|null
     */
    public static function constantTypeOf(Expr\ConstFetch $constant): string|null
    {
        return match ($constant->name->toLowerString()) {
            'null' => 'null',
            'true', 'false' => 'bool',
            default => null,
        };
    }

    /**
     * @param  Expr  $value
     * @return bool
     */
    public static function isComparison(Expr $value): bool
    {
        return $value instanceof BinaryOp\Identical || $value instanceof BinaryOp\NotIdentical
            || $value instanceof BinaryOp\Equal || $value instanceof BinaryOp\NotEqual
            || $value instanceof BinaryOp\Smaller || $value instanceof BinaryOp\SmallerOrEqual
            || $value instanceof BinaryOp\Greater || $value instanceof BinaryOp\GreaterOrEqual
            || $value instanceof BinaryOp\BooleanAnd || $value instanceof BinaryOp\BooleanOr;
    }

    /**
     * The type of a property of the class read through $this: a declared property or a promoted constructor parameter.
     */
    public static function propertyTypeOf(Expr\PropertyFetch $fetch, Stmt\Class_|Stmt\Trait_|Stmt\Enum_ $class): string|null
    {
        $isLocal = $fetch->var instanceof Expr\Variable && $fetch->var->name === 'this' && $fetch->name instanceof Identifier;

        if (! $isLocal) {
            return null;
        }

        $name = $fetch->name->toString();

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $item) {
                if ($item->name->toString() === $name) {
                    return self::declaredTypeOf($property->type, $class);
                }
            }
        }

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $isPromoted = $parameter->flags !== 0 && $parameter->var instanceof Expr\Variable && $parameter->var->name === $name;

            if ($isPromoted) {
                return self::declaredTypeOf($parameter->type, $class);
            }
        }

        return null;
    }

    /**
     * The declared return type of a method of the same class, called through $this, self or static.
     */
    public static function methodTypeOf(Expr\MethodCall|Expr\StaticCall $call, Stmt\Class_|Stmt\Trait_|Stmt\Enum_ $class): string|null
    {
        $receiver = $call instanceof Expr\MethodCall ? $call->var : $call->class;

        $isLocal = $receiver instanceof Expr\Variable ? $receiver->name === 'this' : $receiver instanceof Name && in_array($receiver->toLowerString(), [
            'self',
            'static',
        ], true);

        if (! $isLocal || ! $call->name instanceof Identifier) {
            return null;
        }

        return self::declaredTypeOf($class->getMethod($call->name->toString())?->returnType, $class);
    }

    /**
     * @param  Expr  $first
     * @param  Expr  $second
     * @param  Stmt\Class_|Stmt\Trait_|Stmt\Enum_  $class
     * @return string|null
     */
    public static function joinedTypeOf(Expr $first, Expr $second, Stmt\Class_|Stmt\Trait_|Stmt\Enum_ $class): string|null
    {
        $types = [
            self::valueTypeOf($first, $class),
            self::valueTypeOf($second, $class),
        ];

        if (in_array(null, $types, true)) {
            return null;
        }

        return self::joined($types);
    }

    /**
     * The type a declaration writes, as one description; none for a type the tree cannot name (static, an intersection).
     */
    public static function declaredTypeOf(Node|null $type, Stmt\Class_|Stmt\Trait_|Stmt\Enum_ $class): string|null
    {
        $segments = match (true) {
            $type instanceof Identifier => [$type->name],
            $type instanceof Name => [self::classNameOf($type, $class)],
            $type instanceof Node\NullableType => [
                self::declaredTypeOf($type->type, $class),
                'null',
            ],
            $type instanceof Node\UnionType => array_map(self::declaredTypeOf(?, $class), $type->types),
            default => [null],
        };

        if (in_array(null, $segments, true)) {
            return null;
        }

        return self::joined($segments);
    }

    /**
     * @param  Name  $name
     * @param  Stmt\Class_|Stmt\Trait_|Stmt\Enum_  $class
     * @return string|null
     */
    public static function classNameOf(Name $name, Stmt\Class_|Stmt\Trait_|Stmt\Enum_ $class): string|null
    {
        return match ($name->toLowerString()) {
            'self' => $class->namespacedName?->toString(),
            'static', 'parent' => null,
            default => CodebaseTree::resolvedNameOf($name),
        };
    }

    /**
     * The types as one union, each once and null last.
     *
     * @param  array<string>  $types
     * @return string
     */
    public static function joined(array $types): string
    {
        $pieces = array_values(array_unique(array_merge(...array_map(explode('|', ?), $types))));
        $withoutNull = array_values(array_diff($pieces, ['null']));

        return implode('|', in_array('null', $pieces, true) ? [
            ...$withoutNull,
            'null',
        ] : $withoutNull);
    }

    /**
     * The type of a variable read at a node: a parameter of the closure or method around it, or what the method
     * assigns it as its only value.
     */
    public static function variableTypeOf(string $name, Node $at, Stmt\Class_|Stmt\Trait_|Stmt\Enum_ $class): string|null
    {
        for ($scope = $at->getAttribute('parent'); $scope !== null; $scope = $scope->getAttribute('parent')) {
            $isFunction = $scope instanceof Expr\Closure || $scope instanceof Expr\ArrowFunction || $scope instanceof Stmt\ClassMethod;

            foreach ($isFunction ? $scope->params : [] as $parameter) {
                if ($parameter->var instanceof Expr\Variable && $parameter->var->name === $name) {
                    return self::parameterTypeOf($parameter, $class);
                }
            }

            if ($scope instanceof Stmt\ClassMethod) {
                return self::assignedTypeOf($name, $scope, $at, $class);
            }
        }

        return null;
    }

    /**
     * @param  Param  $parameter
     * @param  Stmt\Class_|Stmt\Trait_|Stmt\Enum_  $class
     * @return string|null
     */
    public static function parameterTypeOf(Param $parameter, Stmt\Class_|Stmt\Trait_|Stmt\Enum_ $class): string|null
    {
        if ($parameter->variadic) {
            return 'array';
        }

        return self::declaredTypeOf($parameter->type, $class);
    }
}
