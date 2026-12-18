<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what TrailingNullTest finds: gives every trailing nullable parameter the default null, then drops the nulls
 * callers pass at the end of a call to a method of the project that defaults them.
 */
final class TrailingNullRemover extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->defaultNullables(...),
            $this->dropCallerNulls(...),
        ];
    }

    /**
     * Gives each trailing nullable parameter without a default the default null.
     */
    private function defaultNullables(CodebaseTree $tree): void
    {
        foreach ($tree->nodesOf(FunctionLike::class, null, self::hasTrailingNullableWithoutDefault(...)) as [$file, $function]) {
            foreach (self::trailingNullablesWithoutDefault($function) as $parameter) {
                $parameter->default = self::null();

                $file->markChanged();
            }
        }
    }

    /**
     * Drops the nulls a call passes last, while the method it calls defaults each of those parameters to null.
     */
    private function dropCallerNulls(CodebaseTree $tree): void
    {
        foreach ($tree->nodesOf(CallLike::class, 'null', self::endsWithNull(...)) as [$file, $call]) {
            if (! $call instanceof Expr\New_ && ! $call instanceof Expr\StaticCall && ! $call instanceof MethodCall) {
                continue;
            }

            $method = self::calledMethod($tree, $call);

            if ($method !== null && self::dropTrailingNulls($call, $method)) {
                $file->markChanged();
            }
        }
    }

    /**
     * @param  FunctionLike  $function
     * @return bool
     */
    private static function hasTrailingNullableWithoutDefault(FunctionLike $function): bool
    {
        return self::trailingNullablesWithoutDefault($function) !== [];
    }

    /**
     * Whether the call's last argument is a null, the only calls whose nulls may go.
     */
    private static function endsWithNull(CallLike $call): bool
    {
        if ($call->isPartialFunctionApplication()) {
            return false;
        }

        $arguments = $call->getArgs();
        $last = end($arguments);

        return $last instanceof Arg && self::isNull($last->value);
    }

    /**
     * The parameters from the last one back while each may default to null, those without a default yet.
     *
     * @param  FunctionLike  $function
     * @return list<Param>
     */
    private static function trailingNullablesWithoutDefault(FunctionLike $function): array
    {
        $found = [];

        foreach (array_reverse($function->getParams()) as $parameter) {
            if (! self::canDefaultToNull($parameter)) {
                break;
            }

            if ($parameter->default === null) {
                $found[] = $parameter;
            }
        }

        return $found;
    }

    /**
     * @param  Param  $parameter
     * @return bool
     */
    private static function canDefaultToNull(Param $parameter): bool
    {
        if ($parameter->variadic || ($parameter->default !== null && ! self::isNull($parameter->default))) {
            return false;
        }

        $type = $parameter->type;

        return match (true) {
            $type instanceof NullableType => true,
            $type instanceof Identifier => $type->toLowerString() === 'null',
            $type instanceof UnionType => array_any($type->types, self::isNullType(...)),
            default => false,
        };
    }

    /**
     * @param  Node  $type
     * @return bool
     */
    private static function isNullType(Node $type): bool
    {
        return $type instanceof Identifier && $type->toLowerString() === 'null';
    }

    /**
     * The project method the call reaches for certain: a static or new on a named class, a call on $this in a final
     * class, a call on an object made right there, or a call on a parameter typed with a final class.
     */
    private static function calledMethod(CodebaseTree $tree, CallLike $call): ClassMethod|null
    {
        $target = self::targetOf($call);

        if ($target === null) {
            return null;
        }

        [$class, $method] = $target;
        $called = $tree->methodOf($class, $method);
        $isOnParameter = $call instanceof MethodCall && self::isTypedParameter($call->var);

        if ($called === null || ($isOnParameter && ! self::isInFinalClass($called))) {
            return null;
        }

        return $called;
    }

    /**
     * Whether the method is declared in a final class, so no subclass changes its defaults.
     */
    private static function isInFinalClass(ClassMethod $method): bool
    {
        $class = $method->getAttribute('parent');

        return $class instanceof Class_ && $class->isFinal();
    }

    /**
     * Whether the value is a variable the enclosing function takes as a parameter typed with a class.
     */
    private static function isTypedParameter(Expr $value): bool
    {
        return self::parameterTypeOf($value) instanceof Name;
    }

    /**
     * The declared type of the enclosing function's parameter the variable names, or null when it names none.
     */
    private static function parameterTypeOf(Expr $value): Node|null
    {
        if (! $value instanceof Expr\Variable || ! is_string($value->name) || $value->name === 'this') {
            return null;
        }

        $function = $value->getAttribute('parent');

        while ($function instanceof Node && ! $function instanceof FunctionLike) {
            $function = $function->getAttribute('parent');
        }

        if (! $function instanceof FunctionLike) {
            return null;
        }

        foreach ($function->getParams() as $parameter) {
            if ($parameter->var instanceof Expr\Variable && $parameter->var->name === $value->name) {
                return $parameter->type;
            }
        }

        return null;
    }

    /**
     * @param  CallLike  $call
     * @return array{string, string}|null the class and the method
     */
    private static function targetOf(CallLike $call): array|null
    {
        if ($call->isPartialFunctionApplication()) {
            return null;
        }

        return match (true) {
            $call instanceof Expr\New_ && $call->class instanceof Name => self::classOf($call->class, $call, '__construct'),
            $call instanceof Expr\StaticCall && $call->class instanceof Name && $call->name instanceof Identifier => self::classOf($call->class, $call, $call->name->toString()),
            $call instanceof MethodCall && $call->name instanceof Identifier => self::receiverOf($call->var, $call->name->toString()),
            default => null,
        };
    }

    /**
     * @param  Expr  $receiver
     * @param  string  $method
     * @return array{string, string}|null
     */
    private static function receiverOf(Expr $receiver, string $method): array|null
    {
        if ($receiver instanceof Expr\New_ && $receiver->class instanceof Name) {
            return self::classOf($receiver->class, $receiver, $method);
        }

        $type = self::parameterTypeOf($receiver);

        if ($type instanceof Name) {
            return self::classOf($type, $receiver, $method);
        }

        $isCurrent = $receiver instanceof Expr\Variable && $receiver->name === 'this';
        $class = $isCurrent ? self::enclosingClass($receiver) : null;

        if (! $class instanceof Class_ || ! $class->isFinal() || $class->namespacedName === null) {
            return null;
        }

        return [
            $class->namespacedName->toString(),
            $method,
        ];
    }

    /**
     * The class a name stands for at the call, refusing static, whose class only the running code knows.
     *
     * @param  Name  $name
     * @param  Node  $site
     * @param  string  $method
     * @return array{string, string}|null
     */
    private static function classOf(Name $name, Node $site, string $method): array|null
    {
        $written = $name->toLowerString();

        if ($written === 'static' || $written === 'parent') {
            return null;
        }

        if ($written === 'self') {
            $class = self::enclosingClass($site)?->namespacedName?->toString();

            if ($class === null) {
                return null;
            }

            return [
                $class,
                $method,
            ];
        }

        return [
            CodebaseTree::resolvedNameOf($name),
            $method,
        ];
    }

    /**
     * @param  Node  $node
     * @return ClassLike|null
     */
    private static function enclosingClass(Node $node): ClassLike|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof ClassLike) {
            $parent = $parent->getAttribute('parent');
        }

        if ($parent instanceof ClassLike) {
            return $parent;
        }

        return null;
    }

    /**
     * Drops the call's last arguments while each is a null without a comment its parameter defaults to; answers whether
     * it dropped any.
     */
    private static function dropTrailingNulls(Expr\New_|Expr\StaticCall|MethodCall $call, ClassMethod $method): bool
    {
        $arguments = $call->getArgs();

        // An unpacked argument fills parameters only the running code knows, so its nulls stay.
        if (array_any($arguments, self::isUnpacked(...))) {
            return false;
        }

        $parameters = self::parametersByName($method);
        $kept = count($arguments);

        while ($kept > 0 && self::isDroppable($arguments[$kept - 1], $kept - 1, $method, $parameters)) {
            $kept--;
        }

        if ($kept === count($arguments)) {
            return false;
        }

        $call->args = array_slice($call->args, 0, $kept);

        return true;
    }

    /**
     * @param  Arg  $argument
     * @return bool
     */
    private static function isUnpacked(Arg $argument): bool
    {
        return $argument->unpack;
    }

    /**
     * @param  Arg  $argument
     * @param  int  $position
     * @param  ClassMethod  $method
     * @param  array<string, Param>  $parameters
     * @return bool
     */
    private static function isDroppable(Arg $argument, int $position, ClassMethod $method, array $parameters): bool
    {
        if ($argument->unpack || ! self::isNull($argument->value) || $argument->getComments() !== []) {
            return false;
        }

        $parameter = $argument->name === null
            ? ($method->getParams()[$position] ?? null)
            : ($parameters[$argument->name->toString()] ?? null);

        return $parameter instanceof Param && $parameter->default !== null && self::isNull($parameter->default);
    }

    /**
     * @param  ClassMethod  $method
     * @return array<string, Param>
     */
    private static function parametersByName(ClassMethod $method): array
    {
        $byName = [];

        foreach ($method->getParams() as $parameter) {
            if ($parameter->var instanceof Expr\Variable && is_string($parameter->var->name)) {
                $byName[$parameter->var->name] = $parameter;
            }
        }

        return $byName;
    }

    /**
     * @param  Expr  $expression
     * @return bool
     */
    private static function isNull(Expr $expression): bool
    {
        return $expression instanceof ConstFetch && $expression->name->toLowerString() === 'null';
    }

    /**
     * @return ConstFetch
     */
    private static function null(): ConstFetch
    {
        return new ConstFetch(new Name('null'));
    }

    // ----------[ Tests ]----------

    /**
     * The trailing-nulls tool on one shared tree: its first step defaults the last nullable parameter, its second drops the
     * nulls callers then no longer need to pass, and a call that unpacks its arguments keeps them; nothing is written.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'The last nullable parameter gets its default, then the nulls callers passed at the end go',
                        new TrailingNullRemover(),
                        [
                            'tests/Fixtures/RefactorTools/Lamp.php',
                        ],
                    ),
                ];
            }
        };
    }
}
