<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\Reflector;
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
use Tests\Support\ScanCache\NodeIndex;

/**
 * The types an expression's value is declared to be, read from a parsed tree without type inference. 'string' marks
 * a class name held as text, 'mixed' a value declared mixed or left untyped, and a trailing [] a list of the type.
 */
final readonly class DeclaredTypeReader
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
     * @param  Closure  $replies
     * @param  (Closure(Expr): (list<string>|null))|null  $values  the types of expressions the caller reads itself, such as
     *                                                             literals or yields; null where it reads none
     */
    public function __construct(private Closure $replies, private Closure|null $values = null) {}

    /**
     * @param  Expr  $expression
     * @param  int  $depth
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
                && $expression->name->toString() === 'class' => [
                    $expression->class->toString(),
                    'string',
                ],
            $expression instanceof Expr\Variable && is_string($expression->name) => $this->variableTypes($expression, $depth),
            $expression instanceof Expr\PropertyFetch => $this->propertyTypes($expression, $depth),
            $expression instanceof Expr\MethodCall, $expression instanceof Expr\NullsafeMethodCall => $this->replyTypes(
                $expression,
                $depth,
            ),
            $expression instanceof Expr\StaticCall && $expression->class instanceof Name => [$expression->class->toString()],
            default => [],
        };
    }

    /**
     * @param  Identifier|Name|ComplexType  $type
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
     * @param  Node  $node
     * @param  class-string<TNode>  $type
     * @return TNode|null
     */
    public static function enclosing(Node $node, string $type): Node|null
    {
        $enclosingType = Reflector::of($type);
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node) {
            if ($enclosingType->isInstance($parent)) {
                return $parent;
            }

            $parent = $parent->getAttribute('parent');
        }

        return null;
    }

    /**
     * What a variable is declared or given in its function: its parameter type, the value assigned to it, the class
     * name it holds, or the element of the list it iterates.
     *
     * @param  Expr\Variable  $variable
     * @param  int  $depth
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
                if ($parameter->type === null) {
                    return [
                        'mixed',
                    ];
                }

                return self::namesIn($parameter->type);
            }
        }

        foreach (NodeIndex::findInstanceOf((array) $function->getStmts(), Expr\Assign::class) as $assign) {
            if ($assign->var instanceof Expr\Variable && $assign->var->name === $variable->name
                && $assign->getStartLine() <= $variable->getStartLine()) {
                return $this->typesOf($assign->expr, $depth + 1);
            }
        }

        foreach (NodeIndex::findInstanceOf((array) $function->getStmts(), Stmt\Foreach_::class) as $loop) {
            if ($loop->valueVar instanceof Expr\Variable && $loop->valueVar->name === $variable->name) {
                return array_map(rtrim(?, '[]'), $this->typesOf($loop->expr, $depth + 1));
            }
        }

        return [];
    }

    /**
     * @param  Expr\PropertyFetch  $fetch
     * @param  int  $depth
     * @return list<string>
     */
    private function propertyTypes(Expr\PropertyFetch $fetch, int $depth): array
    {
        $class = self::enclosing($fetch, Stmt\ClassLike::class);

        if (! $class instanceof Stmt\ClassLike || ! $fetch->name instanceof Identifier) {
            return [];
        }

        $readsThis = $fetch->var instanceof Expr\Variable && $fetch->var->name === 'this';

        if (! $readsThis) {
            $declaredType = self::declaredTypeOf(?, $fetch->name->toString());

            return array_merge([], ...array_map($declaredType, $this->typesOf($fetch->var, $depth + 1)));
        }

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $declared) {
                if ($declared->name->toString() === $fetch->name->toString()) {
                    if ($property->type === null) {
                        return [];
                    }

                    return self::namesIn($property->type);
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
     * @param  Expr\MethodCall|Expr\NullsafeMethodCall  $call
     * @param  int  $depth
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

            if ($isNativeTag) {
                return [
                    $found[1],
                ];
            }

            if ($declared->returnType === null) {
                return [];
            }

            return self::namesIn($declared->returnType);
        }

        return array_merge([], ...array_map(
            fn (string $receiver) => self::declaredReturnOf($receiver, $call->name->toString()),
            $receivers,
        ));
    }

    /**
     * The declared type of a known class's property; none for an unknown class or property.
     *
     * @param  string  $class
     * @param  string  $property
     * @return list<string>
     */
    private static function declaredTypeOf(string $class, string $property): array
    {
        if (! Reflector::exists($class) || ! Reflector::of($class)->hasProperty($property)) {
            return [];
        }

        return array_values(iterator_to_array(Reflector::of($class)->property($property)->namedType()));
    }

    /**
     * The declared return of a known class's method, by its names; none for an unknown class or method.
     *
     * @param  string  $class
     * @param  string  $method
     * @return list<string>
     */
    private static function declaredReturnOf(string $class, string $method): array
    {
        if (! Reflector::exists($class)) {
            return [];
        }

        $type = Reflector::of($class);

        if (! $type->hasMethod($method)) {
            return [];
        }

        return $type->method($method)->returnType()->map(
            fn (DeclaredType $declared) => $declared->names(),
        )->getOrElse([]);
    }
}
