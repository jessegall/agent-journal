<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Illuminate\Container\Container;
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
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what TrailingNullTest finds: gives every trailing nullable parameter the default null, then drops the nulls
 * callers pass at the end of a call to a method of the project that defaults them.
 */
final class TrailingNulls extends RefactorTool
{
    // ----------[ Steps ]----------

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
            $method = self::calledMethod($tree, $call);

            if ($method !== null && self::dropTrailingNulls($call, $method)) {
                $file->markChanged();
            }
        }
    }

    private static function hasTrailingNullableWithoutDefault(FunctionLike $function): bool
    {
        return self::trailingNullablesWithoutDefault($function) !== [];
    }

    /**
     * Whether the call's last argument is a null, the only calls whose nulls may go.
     */
    private static function endsWithNull(CallLike $call): bool
    {
        if ($call->isFirstClassCallable()) {
            return false;
        }

        $arguments = $call->getArgs();
        $last = end($arguments);

        return $last instanceof Arg && self::isNull($last->value);
    }

    /**
     * The parameters from the last one back while each may default to null, those without a default yet.
     *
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

    private static function isNullType(Node $type): bool
    {
        return $type instanceof Identifier && $type->toLowerString() === 'null';
    }

    /**
     * The project method the call reaches for certain: a static or new on a named class, a call on $this in a final
     * class, or a call on an object made right there.
     */
    private static function calledMethod(CodebaseTree $tree, CallLike $call): ClassMethod|null
    {
        $target = self::targetOf($call);

        if ($target === null) {
            return null;
        }

        [$class, $method] = $target;

        return $tree->methodOf($class, $method);
    }

    /**
     * @return array{string, string}|null the class and the method
     */
    private static function targetOf(CallLike $call): array|null
    {
        if ($call->isFirstClassCallable()) {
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
     * @return array{string, string}|null
     */
    private static function receiverOf(Expr $receiver, string $method): array|null
    {
        if ($receiver instanceof Expr\New_ && $receiver->class instanceof Name) {
            return self::classOf($receiver->class, $receiver, $method);
        }

        $isThis = $receiver instanceof Expr\Variable && $receiver->name === 'this';
        $class = $isThis ? self::enclosingClass($receiver) : null;

        if (! $class instanceof Class_ || ! $class->isFinal() || $class->namespacedName === null) {
            return null;
        }

        return [$class->namespacedName->toString(), $method];
    }

    /**
     * The class a name stands for at the call, refusing static, whose class only the running code knows.
     *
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

            return $class === null ? null : [$class, $method];
        }

        return [CodebaseTree::resolvedNameOf($name), $method];
    }

    private static function enclosingClass(Node $node): ClassLike|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof ClassLike) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent instanceof ClassLike ? $parent : null;
    }

    /**
     * Drops the call's last arguments while each is a null without a comment its parameter defaults to; answers whether
     * it dropped any.
     */
    private static function dropTrailingNulls(CallLike $call, ClassMethod $method): bool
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

    private static function isUnpacked(Arg $argument): bool
    {
        return $argument->unpack;
    }

    /**
     * @param  array<string, Param>  $parameters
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

    private static function isNull(Expr $expression): bool
    {
        return $expression instanceof ConstFetch && $expression->name->toLowerString() === 'null';
    }

    private static function null(): ConstFetch
    {
        return new ConstFetch(new Name('null'));
    }

    // ----------[ Tests ]----------

    /**
     * The trailing-nulls tool on one shared tree: its first step defaults the last nullable parameter, its second drops the
     * nulls callers then no longer need to pass, and a call that unpacks its arguments keeps them; nothing is written.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            private const string FIXTURE = __DIR__.'/../../../../tests/Fixtures/RefactorTools/Lamp.php';

            public function test_the_default_comes_first_and_then_the_nulls_callers_passed_go(): void
            {
                $path = (string) realpath(self::FIXTURE);
                $tree = new CodebaseTree([$path]);

                new TrailingNulls()->run($tree, new Committer(false), new Container());

                $file = $tree->touchedFiles()[0];
                $statements = new ParserFactory()->createForNewestSupportedVersion()->parse($file->committedCode()) ?? [];
                $finder = new NodeFinder();
                $parameters = $finder->findInstanceOf($statements, Param::class);
                $calls = $finder->findInstanceOf($statements, MethodCall::class);
                $defaulted = array_map(static fn (Param $parameter) => $parameter->default !== null, $parameters);
                $argumentCounts = array_map(static fn (MethodCall $call) => count($call->args), $calls);

                $this->assertSame([false, true, false], $defaulted);
                $this->assertSame([1, 1, 2], $argumentCounts);
                $this->assertSame((string) file_get_contents($path), $file->code);
            }
        };
    }
}
