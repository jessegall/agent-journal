<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\CallableMethodReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ReadsEveryFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Removes each parameter UnusedParameterValidator finds, from its method or its whole family, with its argument at
 * every call tied to the method by the receiver's type. Takes no arguments.
 */
final class UnusedParameterRemover extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * The methods whose argument names the receiver's class: $this->domain(X::class), $this->makeApi(X::class) and
     * a container's make(X::class).
     */
    private const array CLASS_ARGUMENT_CALLS = [
        'domain',
        'makeApi',
        'make',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->removeUnusedParameters(...),
            $this->removeFamilyParameters(...),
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
                $passed = CallableMethodReader::passedMethodsOf($file->nodesOf(CallLike::class));

                foreach ($class->getMethods() as $method) {
                    $isKept = $method->stmts === null || self::isRoutedByItsParameters($method) || in_array($method->name->toString(), $passed, true)
                        || self::isDeclaredAbove($tree, $class, $method->name->toString());

                    if ($isKept) {
                        continue;
                    }

                    $hasUnread = array_any($method->params, static fn (Param $parameter): bool => ! self::isRead($method, $parameter));
                    $untied = $hasUnread ? self::untiedCallsOf($tree, [$method->name->toString()]) : [];

                    foreach (array_reverse($method->params, true) as $index => $parameter) {
                        if (! self::isRead($method, $parameter) && $untied !== []) {
                            fwrite(STDERR, "by hand: {$className}::{$method->name} \$".self::nameOf($parameter).': '.reset($untied)." calls the method on a receiver the tool cannot tie to a class\n");

                            continue;
                        }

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
     * Removes each parameter of an abstract or interface method of the project that none of its implementations
     * reads, from the declaration and every implementation, then its argument from every call.
     */
    #[ReadsEveryFile('any type of the project may declare an abstract method, and any class may implement it')]
    private function removeFamilyParameters(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);
        $declarations = [];
        $implementations = [];

        foreach ($tree->files() as $file) {
            foreach ($file->nodesOf(ClassLike::class) as $type) {
                $name = $type->namespacedName?->toString() ?? '';
                $isContract = $type instanceof Interface_ || ($type instanceof Class_ && $type->isAbstract());

                foreach ($type->getMethods() as $method) {
                    $methodName = $method->name->toString();

                    if ($method->stmts === null && $isContract && ! self::isDeclaredAbove($tree, $type, $methodName)) {
                        $declarations[$name][$methodName] = [
                            $file,
                            $method,
                        ];
                    }

                    if ($method->stmts !== null && $type instanceof Class_) {
                        foreach ($types->ancestorsOfDeclaration($type) as $ancestor) {
                            $implementations[$ancestor][$methodName][] = [
                                $file,
                                $method,
                                $name,
                            ];
                        }
                    }
                }
            }
        }

        $removed = [];
        $untied = self::untiedCallsOf($tree, array_merge(...array_map(array_keys(...), array_values($declarations))));

        foreach ($declarations as $type => $methods) {
            foreach ($methods as $methodName => [$file, $method]) {
                $family = $implementations[$type][$methodName] ?? [];
                $unread = self::unreadPlacesOf($method, $family);

                if ($unread === []) {
                    continue;
                }

                if (isset($untied[$methodName])) {
                    fwrite(STDERR, "by hand: {$type}::{$methodName}: no implementation reads a parameter, but {$untied[$methodName]} calls it on a receiver the tool cannot tie to a class\n");

                    continue;
                }

                foreach ([
                    [
                        $file,
                        $method,
                        $type,
                    ],
                    ...$family,
                ] as [$memberFile, $member, $owner]) {
                    foreach ($unread as $index) {
                        $removed[$owner][$methodName][] = [
                            $index,
                            self::nameOf($member->params[$index]),
                        ];

                        array_splice($member->params, $index, 1);
                    }

                    $memberFile->markChanged();
                }
            }
        }

        if ($removed !== []) {
            $this->dropArguments($tree, $removed);
        }
    }

    /**
     * Where each method of the names is called on a receiver whose class the tool cannot find, by the method name.
     *
     * @param  CodebaseTree  $tree
     * @param  list<string>  $methods
     * @return array<string, string>
     */
    private static function untiedCallsOf(CodebaseTree $tree, array $methods): array
    {
        $wanted = array_fill_keys($methods, true);
        $untied = [];

        foreach ($methods === [] ? [] : $tree->files($methods) as $file) {
            foreach ($file->find(static fn (Node $node): bool => $node instanceof MethodCall) as $call) {
                $name = $call instanceof MethodCall && $call->name instanceof Identifier ? $call->name->toString() : '';

                if (isset($wanted[$name]) && ! isset($untied[$name]) && self::receiverOf($call) === '') {
                    $untied[$name] = "{$file->path}:{$call->getStartLine()}";
                }
            }
        }

        return $untied;
    }

    /**
     * The places of the declaration's parameters that no implementation reads, the last place first; none when it
     * has no implementation or one of them is reached by its parameters' types.
     *
     * @param  ClassMethod  $declaration
     * @param  list<array{mixed, ClassMethod, string}>  $family
     * @return list<int>
     */
    private static function unreadPlacesOf(ClassMethod $declaration, array $family): array
    {
        $isKept = $family === [] || array_any($family, static fn (array $member): bool => self::isRoutedByItsParameters($member[1]));

        if ($isKept) {
            return [];
        }

        $unread = [];

        foreach (array_keys($declaration->params) as $index) {
            $isUnread = array_all($family, static fn (array $member): bool => isset($member[1]->params[$index])
                && ! self::isRead($member[1], $member[1]->params[$index]));

            if ($isUnread) {
                $unread[] = $index;
            }
        }

        return array_reverse($unread);
    }

    /**
     * Whether a type above the class or interface declares the method; a type outside the tree may, so it counts.
     */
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
     * Whether a type above the class or interface declares the method, at any depth; a type outside the tree may
     * declare it, so it counts.
     */
    private static function isDeclaredAbove(CodebaseTree $tree, ClassLike $class, string $method): bool
    {
        $above = match (true) {
            $class instanceof Class_ => [
                ...($class->extends === null ? [] : [$class->extends]),
                ...$class->implements,
            ],
            $class instanceof Interface_ => $class->extends,
            default => [],
        };

        foreach ($above as $name) {
            $declaration = $tree->classDeclaration(self::fullNameOf($name));

            if ($declaration === null || $declaration->getMethod($method) !== null) {
                return true;
            }

            if (self::isDeclaredAbove($tree, $declaration, $method)) {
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
                    new ToolFixtureCase(
                        'A parameter no implementation of an abstract method reads goes from the whole family and its calls.',
                        new UnusedParameterRemover(),
                        [
                            'tests/Fixtures/RefactorTools/RemoveUnusedParameters/ShelfLabels.php',
                        ],
                    ),
                ];
            }
        };
    }
}
