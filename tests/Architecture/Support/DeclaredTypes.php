<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Closure;
use PhpParser\Node;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt;
use PhpParser\Node\UnionType;
use PhpParser\NodeFinder;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;

/**
 * The types an expression's value is declared to be, read from a parsed tree without type inference. 'string' marks
 * a class name held as text, 'mixed' a value declared mixed or left untyped, and a trailing [] a list of the type.
 */
final readonly class DeclaredTypes
{
    /**
     * How many steps back a value's type is followed, so a variable given a call on itself ends the search.
     */
    private const int DEEPEST = 6;

    /**
     * @param  Closure(list<string>, string): (list<string>|null)  $answers  what a call answers on receivers of these
     *                                                                       types, when the caller knows; null otherwise
     */
    /**
     * @param  (Closure(Expr): (list<string>|null))|null  $values  the types of expressions the caller reads itself, such as
     *                                                             literals or yields; null where it reads none
     */
    public function __construct(private Closure $replies, private Closure|null $values = null) {}

    /**
     * @return list<string>
     */
    public function typesOf(Expr $expression, int $depth = 0): array
    {
        if ($depth > self::DEEPEST) {
            return [];
        }

        $given = $this->values === null ? null : ($this->values)($expression);

        if ($given !== null) {
            return $given;
        }

        return match (true) {
            $expression instanceof Expr\New_ && $expression->class instanceof Name => [$expression->class->toString()],
            $expression instanceof Expr\ClassConstFetch && $expression->class instanceof Name
                && $expression->name instanceof Identifier
                && $expression->name->toString() === 'class' => [$expression->class->toString(), 'string'],
            $expression instanceof Expr\Variable && is_string($expression->name) => $this->variableTypes($expression, $depth),
            $expression instanceof Expr\PropertyFetch => $this->propertyTypes($expression),
            $expression instanceof Expr\MethodCall, $expression instanceof Expr\NullsafeMethodCall => $this->replyTypes(
                $expression,
                $depth,
            ),
            $expression instanceof Expr\StaticCall && $expression->class instanceof Name => [$expression->class->toString()],
            default => [],
        };
    }

    /**
     * @return list<string>
     */
    public static function namesIn(Identifier|Name|ComplexType $type): array
    {
        return match (true) {
            $type instanceof NullableType => self::namesIn($type->type),
            $type instanceof UnionType, $type instanceof IntersectionType => array_merge(
                [],
                ...array_map(self::namesIn(...), $type->types),
            ),
            $type instanceof Name => [$type->toString()],
            $type instanceof Identifier => [$type->toLowerString()],
            default => [],
        };
    }

    /**
     * @template TNode of Node
     *
     * @param  class-string<TNode>  $type
     * @return TNode|null
     */
    public static function enclosing(Node $node, string $type): Node|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof $type) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent instanceof $type ? $parent : null;
    }

    /**
     * What a variable is declared or given in its function: its parameter type, the value assigned to it, the class
     * name it holds, or the element of the list it iterates.
     *
     * @return list<string>
     */
    private function variableTypes(Expr\Variable $variable, int $depth): array
    {
        $function = self::enclosing($variable, Node\FunctionLike::class);

        if (! $function instanceof Node\FunctionLike) {
            return [];
        }

        foreach ($function->getParams() as $parameter) {
            if ($parameter->var instanceof Expr\Variable && $parameter->var->name === $variable->name) {
                return $parameter->type === null ? ['mixed'] : self::namesIn($parameter->type);
            }
        }

        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf((array) $function->getStmts(), Expr\Assign::class) as $assign) {
            if ($assign->var instanceof Expr\Variable && $assign->var->name === $variable->name
                && $assign->getStartLine() <= $variable->getStartLine()) {
                return $this->typesOf($assign->expr, $depth + 1);
            }
        }

        foreach ($finder->findInstanceOf((array) $function->getStmts(), Stmt\Foreach_::class) as $loop) {
            if ($loop->valueVar instanceof Expr\Variable && $loop->valueVar->name === $variable->name) {
                return array_map(fn (string $type) => rtrim($type, '[]'), $this->typesOf($loop->expr, $depth + 1));
            }
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private function propertyTypes(Expr\PropertyFetch $fetch): array
    {
        $class = self::enclosing($fetch, Stmt\ClassLike::class);

        if (! $class instanceof Stmt\ClassLike || ! $fetch->name instanceof Identifier) {
            return [];
        }

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $declared) {
                if ($declared->name->toString() === $fetch->name->toString()) {
                    return $property->type === null ? [] : self::namesIn($property->type);
                }
            }
        }

        $constructor = $class->getMethod('__construct');

        if ($constructor === null) {
            return [];
        }

        foreach ($constructor->params as $parameter) {
            if ($parameter->flags !== 0 && $parameter->var instanceof Expr\Variable
                && $parameter->var->name === $fetch->name->toString() && $parameter->type !== null) {
                return self::namesIn($parameter->type);
            }
        }

        return [];
    }

    /**
     * What a method call answers: what the caller knows a call on those receivers answers, the return type or plain
     * native @return tag of a method of the same class called on $this, or the declared return of a known class's
     * method.
     *
     * @return list<string>
     */
    private function replyTypes(Expr\MethodCall|Expr\NullsafeMethodCall $call, int $depth): array
    {
        if (! $call->name instanceof Identifier) {
            return [];
        }

        $receivers = $this->typesOf($call->var, $depth + 1);
        $known = ($this->replies)($receivers, strtolower($call->name->toString()));

        if ($known !== null) {
            return $known;
        }

        $class = self::enclosing($call, Stmt\ClassLike::class);
        $isSelf = $call->var instanceof Expr\Variable && $call->var->name === 'this';
        $declared = $isSelf && $class instanceof Stmt\ClassLike ? $class->getMethod($call->name->toString()) : null;

        if ($declared !== null) {
            // A tag is read only where it names a native reflector plainly: a short name could be one of the project's.
            $isNativeTag = preg_match(
                '/@return\s+\\\\?(Reflection\w*)\b/',
                (string) $declared->getDocComment()?->getText(),
                $found,
            ) === 1;

            return $isNativeTag
                ? [$found[1]]
                : ($declared->returnType === null ? [] : self::namesIn($declared->returnType));
        }

        return array_merge([], ...array_map(
            fn (string $receiver) => self::declaredReturnOf($receiver, $call->name->toString()),
            $receivers,
        ));
    }

    /**
     * The declared return of a known class's method, by its names; none for an unknown class or method.
     *
     * @return list<string>
     */
    private static function declaredReturnOf(string $class, string $method): array
    {
        if (! (class_exists($class) || interface_exists($class)) || ! method_exists($class, $method)) {
            return [];
        }

        $type = new ReflectionMethod($class, $method)->getReturnType();

        return $type instanceof ReflectionType ? self::reflectedNames($type) : [];
    }

    /**
     * @return list<string>
     */
    private static function reflectedNames(ReflectionType $type): array
    {
        return match (true) {
            $type instanceof ReflectionNamedType => [$type->getName()],
            $type instanceof ReflectionUnionType => array_merge([], ...array_map(self::reflectedNames(...), $type->getTypes())),
            default => [],
        };
    }
}
