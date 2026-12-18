<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ReadsEveryFile;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Removes each method parameter its body never reads, with its argument at every call tied to the method by the
 * receiver's type; inherited signatures, abstract classes, listener handles and state hooks keep their parameters.
 * Takes no arguments.
 */
final class UnusedParameterRemover extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * The methods whose argument names the receiver's class: $this->domain(X::class) and $this->makeApi(X::class).
     */
    private const array CLASS_ARGUMENT_CALLS = [
        'domain',
        'makeApi',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->removeUnusedParameters(...),
        ];
    }

    /**
     * Removes the unused parameters, then their arguments from every call tied to their methods.
     */
    #[ReadsEveryFile('any method of any class may hold a parameter its body never reads')]
    private function removeUnusedParameters(CodebaseTree $tree): void
    {
        $removed = [];

        foreach ($tree->files() as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                if (! $class instanceof Class_ || $class->isAbstract()) {
                    continue;
                }

                $className = $class->namespacedName?->toString() ?? '';

                foreach ($class->getMethods() as $method) {
                    $isKept = $method->stmts === null || self::isRoutedByItsParameters($method) || self::isDeclaredAbove($tree, $class, $method->name->toString());

                    if ($isKept) {
                        continue;
                    }

                    foreach (array_reverse($method->params, true) as $index => $parameter) {
                        if (! self::isRead($method, $parameter)) {
                            $removed[$className][$method->name->toString()][] = [
                                $index,
                                self::nameOf($parameter),
                            ];

                            array_splice($method->params, $index, 1);

                            $file->markChanged();
                        }
                    }
                }
            }
        }

        if ($removed !== []) {
            $this->dropArguments($tree, $removed);
        }
    }

    /**
     * Drops each removed parameter's argument from every call of its method the tool can tie to the class.
     *
     * @param  CodebaseTree  $tree
     * @param  array<string, array<string, list<array{int, string}>>>  $removed
     */
    private function dropArguments(CodebaseTree $tree, array $removed): void
    {
        $methodNames = array_unique(array_merge(...array_map(array_keys(...), array_values($removed))));

        foreach ($tree->files($methodNames) as $file) {
            foreach ($file->find(static fn (Node $node): bool => $node instanceof MethodCall || $node instanceof StaticCall) as $call) {
                $isCall = $call instanceof MethodCall || $call instanceof StaticCall;
                $method = $isCall && $call->name instanceof Identifier ? $call->name->toString() : '';
                $receiver = $isCall ? self::receiverOf($call) : '';
                $parameters = $removed[$receiver][$method] ?? [];

                if ($isCall && $parameters !== [] && self::dropsFrom($call, $parameters)) {
                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Removes the arguments of the removed parameters from the call, named or at their place, the last place first.
     *
     * @param  MethodCall|StaticCall  $call
     * @param  list<array{int, string}>  $parameters  each removed parameter's place and name, the last place first
     * @return bool
     */
    private static function dropsFrom(MethodCall|StaticCall $call, array $parameters): bool
    {
        $dropped = false;

        foreach ($parameters as [$index, $name]) {
            foreach ($call->args as $location => $argument) {
                $isNamed = $argument instanceof Arg && $argument->name?->toString() === $name;
                $isAtLocation = $argument instanceof Arg && $argument->name === null && $location === $index;

                if ($isNamed || $isAtLocation) {
                    array_splice($call->args, $location, 1);

                    $dropped = true;

                    break;
                }
            }
        }

        return $dropped;
    }

    /**
     * The class a call is made on: its receiver's class, the enclosing class for self::, static:: or $this->.
     */
    private static function receiverOf(MethodCall|StaticCall $call): string
    {
        if ($call instanceof MethodCall) {
            return self::classOf($call->var, $call);
        }

        $isLocal = $call->class instanceof Name && in_array(strtolower($call->class->toString()), [
            'self',
            'static',
        ], true);

        if ($isLocal) {
            return self::enclosing($call, Class_::class)?->namespacedName?->toString() ?? '';
        }

        if ($call->class instanceof Name) {
            return self::fullNameOf($call->class);
        }

        return '';
    }

    /**
     * The class of the expression a method is called on, empty when the tool cannot work it out.
     */
    private static function classOf(Expr $receiver, Node $at): string
    {
        if ($receiver instanceof MethodCall && $receiver->name instanceof Identifier && in_array($receiver->name->toString(), self::CLASS_ARGUMENT_CALLS, true)) {
            $argument = $receiver->args[0] ?? null;
            $value = $argument instanceof Arg ? $argument->value : null;

            if ($value instanceof ClassConstFetch && $value->class instanceof Name) {
                return self::fullNameOf($value->class);
            }

            return '';
        }

        if ($receiver instanceof PropertyFetch && $receiver->var instanceof Variable && $receiver->var->name === 'this' && $receiver->name instanceof Identifier) {
            return self::propertyTypeOf($at, $receiver->name->toString());
        }

        if ($receiver instanceof Variable && $receiver->name === 'this') {
            $class = self::enclosing($at, Class_::class);

            if ($class instanceof Class_) {
                return $class->namespacedName?->toString() ?? '';
            }

            return '';
        }

        if ($receiver instanceof Variable && is_string($receiver->name)) {
            return self::variableTypeOf($at, $receiver->name);
        }

        return '';
    }

    /**
     * The type of the enclosing class's property or promoted parameter of the name.
     */
    private static function propertyTypeOf(Node $at, string $name): string
    {
        $class = self::enclosing($at, Class_::class);

        if (! $class instanceof Class_) {
            return '';
        }

        foreach ($class->getProperties() as $property) {
            if ($property->props[0]->name->toString() === $name && $property->type instanceof Name) {
                return self::fullNameOf($property->type);
            }
        }

        foreach ($class->getMethod('__construct')?->params ?? [] as $parameter) {
            if (self::nameOf($parameter) === $name && $parameter->type instanceof Name) {
                return self::fullNameOf($parameter->type);
            }
        }

        return '';
    }

    /**
     * The type of a local: the enclosing method's parameter of the name, or what the local was assigned from.
     */
    private static function variableTypeOf(Node $at, string $name): string
    {
        $method = self::enclosing($at, ClassMethod::class);

        if (! $method instanceof ClassMethod) {
            return '';
        }

        foreach ($method->params as $parameter) {
            if (self::nameOf($parameter) === $name && $parameter->type instanceof Name) {
                return self::fullNameOf($parameter->type);
            }
        }

        $assignments = new NodeFinder()->find($method->stmts ?? [], static fn (Node $node): bool => $node instanceof Assign && $node->var instanceof Variable && $node->var->name === $name);
        $assignment = $assignments[0] ?? null;

        if ($assignment instanceof Assign) {
            return self::classOf($assignment->expr, $assignment);
        }

        return '';
    }

    /**
     * The nearest enclosing node of the type.
     *
     * @param  Node  $node
     * @param  class-string<Node>  $type
     * @return Node|null
     */
    private static function enclosing(Node $node, string $type): Node|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof $type) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent;
    }

    /**
     * Whether a parent class or an interface the tree holds declares the method; a parent or interface outside the
     * tree may declare it, so it counts.
     */
    private static function isDeclaredAbove(CodebaseTree $tree, Class_ $class, string $method): bool
    {
        $above = [
            ...($class->extends === null ? [] : [$class->extends]),
            ...$class->implements,
        ];

        foreach ($above as $name) {
            $declaration = $tree->classDeclaration(self::fullNameOf($name));

            if ($declaration === null || $declaration->getMethod($method) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the method is reached by its parameters' types: a listener's handle, or a state's on<Moment> hook.
     */
    private static function isRoutedByItsParameters(ClassMethod $method): bool
    {
        $name = $method->name->toString();
        $isHook = preg_match('/^on[A-Z]/', $name) === 1;

        return $isHook || ($name === 'handle' && count($method->params) === 1);
    }

    /**
     * Whether the method's body reads the parameter, or the parameter is a promoted property.
     */
    private static function isRead(ClassMethod $method, Param $parameter): bool
    {
        $name = self::nameOf($parameter);
        $reads = new NodeFinder()->find($method->stmts ?? [], static fn (Node $node): bool => $node instanceof Variable && $node->name === $name);

        return $parameter->flags !== 0 || $name === '' || $reads !== [];
    }

    /**
     * The parameter's name, empty for one the tool cannot name.
     */
    private static function nameOf(Param $parameter): string
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    /**
     * The full name a name in the code stands for.
     */
    private static function fullNameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName', $name);

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        return $name->toString();
    }

    // ----------[ Tests ]----------

    /**
     * An unused parameter goes with its arguments, and a call the tool cannot tie keeps its own.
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
                        'An unused parameter goes with the arguments of every call tied to its method.',
                        new UnusedParameterRemover(),
                        [
                            'tests/Fixtures/RefactorTools/RemoveUnusedParameters/Shelves.php',
                        ],
                    ),
                ];
            }
        };
    }
}
