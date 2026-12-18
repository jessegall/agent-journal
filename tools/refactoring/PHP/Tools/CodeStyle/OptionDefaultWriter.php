<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\None;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\OptionParameterValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Puts each method's Option parameters after its other ones, before a Data it takes last, and gives the Options at the
 * end a default of new None(). Arguments move with their parameters at every call, so a method is reordered only where
 * all its calls are found: a constructor of a final class, a static method of a final class, and a private method. A
 * method passed on as a callable, or called with spread arguments, is left for a hand fix.
 */
final class OptionDefaultWriter extends RefactorTool
{
    /**
     * The name of a constructor.
     */
    private const string CONSTRUCTOR = '__construct';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeDefaults(...),
        ];
    }

    /**
     * Reorders and defaults every method whose Options are out of place.
     */
    private function writeDefaults(CodebaseTree $tree): void
    {
        $orders = [];
        $calls = [];

        foreach ($tree->files() as $file) {
            foreach (OptionParameterValidator::misplacedIn($file->statements) as [$class, $method]) {
                $key = $class.'::'.strtolower($method->name->toString());
                $orders[$key] ??= [$file, $method, $class];
            }

            foreach ($file->nodesOf(Class_::class) as $class) {
                $className = $class->namespacedName?->toString() ?? '';

                foreach ($this->callsIn($class, $className) as [$target, $call]) {
                    $calls[$target][] = [$file, $call];
                }
            }
        }

        foreach ($orders as $key => [$file, $method, $class]) {
            $this->rewriteMethod($tree, $file, $method, $class, $calls[$key] ?? []);
        }
    }

    /**
     * Reorders one method and its calls, or only gives its last Options their default when no move is needed.
     *
     * @param  list<array{TreeFile, CallLike}>  $calls
     */
    private function rewriteMethod(CodebaseTree $tree, TreeFile $file, ClassMethod $method, string $class, array $calls): void
    {
        $order = self::orderOf($method);
        $needsMove = $order !== array_keys($method->params);

        if ($needsMove && ! $this->canReorder($tree, $method, $class, $calls)) {
            return;
        }

        if ($needsMove) {
            $method->params = array_map(static fn (int $position): Param => $method->params[$position], $order);

            foreach ($calls as [$callFile, $call]) {
                self::reorderCall($call, $order);

                $callFile->markChanged();
            }
        }

        if (! self::endsWithData($method)) {
            $this->defaultLastOptions($file, $method);
        }

        $file->markChanged();
    }

    /**
     * The new order of the method's parameters, by their old places: the others, then the Options, then a Data it takes
     * last.
     *
     * @return list<int>
     */
    private static function orderOf(ClassMethod $method): array
    {
        $count = count($method->params);
        $kept = self::endsWithData($method) ? $count - 1 : $count;
        $positions = $kept > 0 ? range(0, $kept - 1) : [];
        $data = $kept < $count ? [$kept] : [];
        $plain = array_values(array_filter($positions, static fn (int $position): bool => ! OptionParameterValidator::isOption($method->params[$position])));
        $options = array_values(array_diff($positions, $plain));

        return [...$plain, ...$options, ...$data];
    }

    /**
     * Whether the method's last parameter is a Data, which keeps its place.
     */
    private static function endsWithData(ClassMethod $method): bool
    {
        $last = end($method->params);

        return $last !== false && ! OptionParameterValidator::isOption($last) && OptionParameterValidator::isValue($last);
    }

    /**
     * Whether every call of the method is known and plain: a final class's constructor or static method, or a private
     * method, never passed on as a callable or called with spread arguments.
     *
     * @param  list<array{TreeFile, CallLike}>  $calls
     */
    private function canReorder(CodebaseTree $tree, ClassMethod $method, string $class, array $calls): bool
    {
        $declaration = $tree->classDeclaration($class);
        $isFinal = $declaration instanceof Class_ && $declaration->isFinal();
        $isReachable = $method->isPrivate() || ($isFinal && ($method->isStatic() || $method->name->toString() === self::CONSTRUCTOR));

        foreach ($calls as [, $call]) {
            if ($call->isFirstClassCallable() || array_any($call->getArgs(), static fn (Arg $argument): bool => $argument->unpack)) {
                return false;
            }
        }

        return $isReachable;
    }

    /**
     * Gives each Option at the end of the method a default of new None().
     */
    private function defaultLastOptions(TreeFile $file, ClassMethod $method): void
    {
        foreach (array_reverse($method->params) as $parameter) {
            if (! OptionParameterValidator::isOption($parameter)) {
                return;
            }

            if ($parameter->default === null) {
                $parameter->default = new New_(new Name('None'));

                $file->import(None::class);
            }
        }
    }

    /**
     * Puts the arguments of a call that names its method in the new order.
     *
     * @param  list<int>  $order
     */
    private static function reorderCall(CallLike $call, array $order): void
    {
        if ($call instanceof New_ || $call instanceof StaticCall || $call instanceof MethodCall) {
            self::reorderArguments($call, $order);
        }
    }

    /**
     * Puts the call's arguments in the new order; named arguments stay where they are.
     *
     * @param  list<int>  $order
     */
    private static function reorderArguments(New_|StaticCall|MethodCall $call, array $order): void
    {
        $arguments = $call->getArgs();
        $positional = array_values(array_filter($arguments, static fn (Arg $argument): bool => $argument->name === null));
        $named = array_values(array_filter($arguments, static fn (Arg $argument): bool => $argument->name !== null));
        $moved = [];

        foreach ($order as $old) {
            if (isset($positional[$old])) {
                $moved[] = $positional[$old];
            }
        }

        $call->args = [...self::keptPrefix($moved, $positional), ...$named];
    }

    /**
     * The moved arguments when the call gave every one up to the last it gives; the call as it was when it skipped
     * one, which only named arguments allow.
     *
     * @param  list<Arg>  $moved
     * @param  list<Arg>  $positional
     * @return list<Arg>
     */
    private static function keptPrefix(array $moved, array $positional): array
    {
        return count($moved) === count($positional) ? $moved : $positional;
    }

    /**
     * The calls inside one class, each with the method it reaches.
     *
     * @return list<array{string, CallLike}>
     */
    private function callsIn(Class_ $class, string $className): array
    {
        $found = [];

        foreach ($class->getMethods() as $method) {
            foreach ($method->stmts ?? [] as $statement) {
                foreach ([$statement, ...self::descendantsOf($statement)] as $node) {
                    $target = self::targetOf($node, $className);

                    if ($target !== null && $node instanceof CallLike) {
                        $found[] = [$target, $node];
                    }
                }
            }
        }

        return $found;
    }

    /**
     * Every node below the node.
     *
     * @return list<Node>
     */
    private static function descendantsOf(Node $node): array
    {
        $found = [];

        foreach ($node->getSubNodeNames() as $name) {
            $children = is_array($node->$name) ? $node->$name : [$node->$name];

            foreach ($children as $child) {
                if ($child instanceof Node) {
                    $found = [...$found, $child, ...self::descendantsOf($child)];
                }
            }
        }

        return $found;
    }

    /**
     * The method a node calls, as Class::method; none for a node that calls nothing it can name.
     */
    private static function targetOf(Node $node, string $className): string|null
    {
        if ($node instanceof New_ && $node->class instanceof Name) {
            return self::classOf($node->class, $className).'::'.self::CONSTRUCTOR;
        }

        if ($node instanceof StaticCall && $node->class instanceof Name && $node->name instanceof Identifier) {
            return self::classOf($node->class, $className).'::'.strtolower($node->name->toString());
        }

        $isOwnCall = $node instanceof MethodCall && $node->var instanceof Variable && $node->var->name === 'this';

        if ($isOwnCall && $node->name instanceof Identifier) {
            return $className.'::'.strtolower($node->name->toString());
        }

        return null;
    }

    /**
     * The class a name stands for, self and static for the class it is written in.
     */
    private static function classOf(Name $name, string $className): string
    {
        $written = strtolower($name->toString());

        if (in_array($written, ['self', 'static'], true)) {
            return $className;
        }

        return $name->getAttribute('resolvedName', $name)->toString();
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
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
                        'Options move after the other parameters with their arguments and get new None(); a public method of a class that is not final keeps its order',
                        new OptionDefaultWriter(),
                        [
                            'tests/Fixtures/RefactorTools/OptionDefaults/Lamp.php',
                            'tests/Fixtures/RefactorTools/OptionDefaults/LampData.php',
                            'tests/Fixtures/RefactorTools/OptionDefaults/Shop.php',
                        ],
                    ),
                ];
            }
        };
    }
}
