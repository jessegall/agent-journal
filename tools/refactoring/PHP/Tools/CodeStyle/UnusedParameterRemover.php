<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\CallableMethodReader;
use Tests\Architecture\Validators\CodeStyle\UnusedParameterValidator;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\FollowedMethodValidator;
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
    private const array CLASS_ARGUMENT_CALLS = ['domain', 'makeApi', 'make'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->removeUnusedParameters(...), $this->removeFamilyParameters(...)];
    }

    /**
     * Removes the unused parameters, then their arguments from every call tied to their methods.
     */
    #[AllowsEveryFile('any method of any class may hold a parameter its body never reads')]
    private function removeUnusedParameters(CodebaseTree $tree): void
    {
        $removed = [];

        foreach ($tree->files() as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                if ($class->isAbstract()) {
                    continue;
                }

                $className = self::nameOfClass($class);
                $passed = CallableMethodReader::passedMethodsOf($file->nodesOf(CallLike::class));

                foreach ($class->getMethods() as $method) {
                    $isKept = $method->stmts === null
                        || UnusedParameterValidator::isFilledByFramework($method)
                        || $className->filter(static fn (string $name): bool => UnusedParameterValidator::isCalledByGate($name, $method))->isDefined()
                        || in_array($method->name->toString(), $passed, true)
                        || self::isDeclaredAbove($tree, $class, $method);

                    if ($isKept) {
                        continue;
                    }

                    $hasUnread = array_any($method->params, static fn (Param $parameter): bool => ! UnusedParameterValidator::isRead($method, $parameter));
                    $untied = $hasUnread && ! $method->isStatic() ? self::untiedCallsOf($tree, [$method->name->toString()]) : [];

                    foreach (array_reverse($method->params, true) as $index => $parameter) {
                        if (UnusedParameterValidator::isRead($method, $parameter)) {
                            continue;
                        }

                        $parameterName = self::nameOf($parameter)->get();

                        if ($untied !== []) {
                            $owner = $className->getOrElse('class@anonymous');

                            fwrite(STDERR, "by hand: {$owner}::{$method->name} \${$parameterName}: ".reset($untied)." calls the method on a receiver the tool cannot tie to a class\n");

                            continue;
                        }

                        foreach ($className as $owner) {
                            $removed[$owner][$method->name->toString()][] = [$index, $parameterName];
                        }

                        array_splice($method->params, $index, 1);

                        $file->markChanged();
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
    #[AllowsEveryFile('any type of the project may declare an abstract method, and any class may implement it')]
    private function removeFamilyParameters(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);
        $declarations = [];
        $implementations = [];

        foreach ($tree->files() as $file) {
            foreach ($file->nodesOf(ClassLike::class) as $type) {
                $name = self::nameOfClass($type);
                $isContract = $type instanceof Interface_ || ($type instanceof Class_ && $type->isAbstract());

                foreach ($type->getMethods() as $method) {
                    $methodName = $method->name->toString();

                    if ($method->stmts === null && $isContract && ! self::isDeclaredAbove($tree, $type, $method)) {
                        $declarations[$name->get()][$methodName] = [$file, $method];
                    }

                    if ($method->stmts !== null && $type instanceof Class_) {
                        foreach ($types->ancestorsOfDeclaration($type) as $ancestor) {
                            $implementations[$ancestor][$methodName][] = [$file, $method, $name];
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
                $unread = self::unreadPositionsOf($method, $family);

                if ($unread === []) {
                    continue;
                }

                if (isset($untied[$methodName])) {
                    fwrite(STDERR, "by hand: {$type}::{$methodName}: no implementation reads a parameter, but {$untied[$methodName]} calls it on a receiver the tool cannot tie to a class\n");

                    continue;
                }

                foreach ([[$file, $method, new Some($type)], ...$family] as [$memberFile, $member, $owner]) {
                    foreach ($unread as $index) {
                        $parameterName = self::nameOf($member->params[$index])->get();

                        foreach ($owner as $ownerName) {
                            $removed[$ownerName][$methodName][] = [$index, $parameterName];
                        }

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
            foreach ($file->nodesOf(MethodCall::class) as $call) {
                if (! $call->name instanceof Identifier) {
                    continue;
                }

                $name = $call->name->toString();

                if (isset($wanted[$name]) && ! isset($untied[$name]) && self::receiverOf($call)->isEmpty()) {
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
     * @param  list<array{mixed, ClassMethod, Option<string>}>  $family
     * @return list<int>
     */
    private static function unreadPositionsOf(ClassMethod $declaration, array $family): array
    {
        $isKept = $family === [] || array_any($family, static fn (array $member): bool => UnusedParameterValidator::isFilledByFramework($member[1]));

        if ($isKept) {
            return [];
        }

        $unread = [];

        foreach (array_keys($declaration->params) as $index) {
            $isUnread = array_all($family, static fn (array $member): bool => isset($member[1]->params[$index])
                && ! UnusedParameterValidator::isRead($member[1], $member[1]->params[$index]));

            if ($isUnread) {
                $unread[] = $index;
            }
        }

        return array_reverse($unread);
    }

    /**
     * Drops each removed parameter's argument from every call of its method the tool can tie to the class.
     *
     * @param  CodebaseTree  $tree
     * @param  array<string, array<string, list<array{int, string}>>>  $removed
     */
    private function dropArguments(CodebaseTree $tree, array $removed): void
    {
        $methodNames = array_values(array_unique(array_merge(...array_map(array_keys(...), array_values($removed)))));

        foreach ($tree->files($methodNames) as $file) {
            foreach ($file->find(static fn (Node $node): bool => $node instanceof MethodCall || $node instanceof StaticCall) as $call) {
                if (! $call instanceof MethodCall && ! $call instanceof StaticCall) {
                    continue;
                }

                if (! $call->name instanceof Identifier) {
                    continue;
                }

                foreach (self::receiverOf($call) as $receiver) {
                    $parameters = $removed[$receiver][$call->name->toString()] ?? [];

                    if ($parameters !== [] && self::dropsFrom($call, $parameters)) {
                        $file->markChanged();
                    }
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
     * The class a call is made on: its receiver's class, the enclosing class for self::, static:: or $this->; none
     * when the tool cannot work it out.
     *
     * @param  MethodCall|StaticCall  $call
     * @return Option<string>
     */
    private static function receiverOf(MethodCall|StaticCall $call): Option
    {
        if ($call instanceof MethodCall) {
            return self::classOf($call->var, $call);
        }

        $isLocal = $call->class instanceof Name && in_array(strtolower($call->class->toString()), [
            'self',
            'static',
        ], true);

        if ($isLocal) {
            return self::enclosingClassNameOf($call);
        }

        if ($call->class instanceof Name) {
            return new Some(self::fullNameOf($call->class));
        }

        return new None();
    }

    /**
     * The class of the expression a method is called on; none when the tool cannot work it out.
     *
     * @param  Expr  $receiver
     * @param  Node  $at
     * @return Option<string>
     */
    private static function classOf(Expr $receiver, Node $at): Option
    {
        if ($receiver instanceof MethodCall && $receiver->name instanceof Identifier && in_array($receiver->name->toString(), self::CLASS_ARGUMENT_CALLS, true)) {
            $argument = $receiver->args[0] ?? null;
            $value = $argument instanceof Arg ? $argument->value : null;

            if ($value instanceof ClassConstFetch && $value->class instanceof Name) {
                return new Some(self::fullNameOf($value->class));
            }

            return new None();
        }

        if ($receiver instanceof PropertyFetch && $receiver->var instanceof Variable && $receiver->var->name === 'this' && $receiver->name instanceof Identifier) {
            return self::propertyTypeOf($at, $receiver->name->toString());
        }

        if ($receiver instanceof Variable && $receiver->name === 'this') {
            return self::enclosingClassNameOf($at);
        }

        if ($receiver instanceof Variable && is_string($receiver->name)) {
            return self::variableTypeOf($at, $receiver->name);
        }

        return new None();
    }

    /**
     * The name of the class the node stands in; none outside a class and in an anonymous one.
     *
     * @param  Node  $at
     * @return Option<string>
     */
    private static function enclosingClassNameOf(Node $at): Option
    {
        $class = self::enclosing($at, Class_::class);

        if ($class instanceof Class_) {
            return self::nameOfClass($class);
        }

        return new None();
    }

    /**
     * The full name of the class; none for an anonymous class.
     *
     * @param  ClassLike  $class
     * @return Option<string>
     */
    private static function nameOfClass(ClassLike $class): Option
    {
        if ($class->namespacedName === null) {
            return new None();
        }

        return new Some($class->namespacedName->toString());
    }

    /**
     * The type of the enclosing class's property or promoted parameter of the name; none when it names no class.
     *
     * @param  Node  $at
     * @param  string  $name
     * @return Option<string>
     */
    private static function propertyTypeOf(Node $at, string $name): Option
    {
        $class = self::enclosing($at, Class_::class);

        if (! $class instanceof Class_) {
            return new None();
        }

        foreach ($class->getProperties() as $property) {
            if ($property->props[0]->name->toString() === $name && $property->type instanceof Name) {
                return new Some(self::fullNameOf($property->type));
            }
        }

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            if (self::isNamed($parameter, $name) && $parameter->type instanceof Name) {
                return new Some(self::fullNameOf($parameter->type));
            }
        }

        return new None();
    }

    /**
     * The type of a local: the enclosing method's parameter of the name, or what the local was assigned from; none
     * when it names no class.
     *
     * @param  Node  $at
     * @param  string  $name
     * @return Option<string>
     */
    private static function variableTypeOf(Node $at, string $name): Option
    {
        $method = self::enclosing($at, ClassMethod::class);

        if (! $method instanceof ClassMethod) {
            return new None();
        }

        foreach ($method->params as $parameter) {
            if (self::isNamed($parameter, $name) && $parameter->type instanceof Name) {
                return new Some(self::fullNameOf($parameter->type));
            }
        }

        $assignments = new NodeFinder()->find($method->stmts ?? [], static fn (Node $node): bool => $node instanceof Assign && $node->var instanceof Variable && $node->var->name === $name);
        $assignment = $assignments[0] ?? null;

        if ($assignment instanceof Assign) {
            return self::classOf($assignment->expr, $assignment);
        }

        return new None();
    }

    /**
     * The nearest enclosing node of the type.
     *
     * @template T of Node
     *
     * @param  Node  $node
     * @param  class-string<T>  $type
     * @return T|null
     */
    private static function enclosing(Node $node, string $type): Node|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof $type) {
            $parent = $parent->getAttribute('parent');
        }

        if ($parent instanceof $type) {
            return $parent;
        }

        return null;
    }

    /**
     * Whether a type above the class or interface declares the method, at any depth; a type outside the tree may
     * declare it, so it counts.
     */
    private static function isDeclaredAbove(CodebaseTree $tree, ClassLike $class, ClassMethod $method): bool
    {
        $types = match (true) {
            $class instanceof Class_ => [...($class->extends === null ? [] : [$class->extends]), ...$class->implements],
            $class instanceof Interface_ => $class->extends,
            default => [],
        };

        $traits = array_map(static fn (TraitUse $use): array => $use->traits, $class->getTraitUses());
        $above = array_merge($types, ...$traits);

        foreach ($above as $name) {
            $declaration = $tree->classDeclaration(self::fullNameOf($name));

            if ($declaration === null && self::isFillingInVendorMethod($method)) {
                return true;
            }

            if ($declaration === null) {
                continue;
            }

            if ($declaration->getMethod($method->name->toString()) !== null) {
                return true;
            }

            if (self::isDeclaredAbove($tree, $declaration, $method)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the method fills in one of a vendor's class: it is marked as an override, or it is a constructor.
     */
    private static function isFillingInVendorMethod(ClassMethod $method): bool
    {
        return $method->name->toString() === '__construct' || FollowedMethodValidator::hasAttribute($method->attrGroups, 'Override');
    }

    /**
     * The parameter's name; none for one the tool cannot name.
     *
     * @param  Param  $parameter
     * @return Option<string>
     */
    private static function nameOf(Param $parameter): Option
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return new Some($parameter->var->name);
        }

        return new None();
    }

    /**
     * Whether the parameter has the name.
     */
    private static function isNamed(Param $parameter, string $name): bool
    {
        return self::nameOf($parameter)->isSameAs(new Some($name));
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
                        ['tests/Fixtures/RefactorTools/RemoveUnusedParameters/Shelves.php'],
                    ),
                    new ToolFixtureCase(
                        'A parameter no implementation of an abstract method reads goes from the whole family and its calls.',
                        new UnusedParameterRemover(),
                        ['tests/Fixtures/RefactorTools/RemoveUnusedParameters/ShelfLabels.php'],
                    ),
                    new ToolFixtureCase(
                        'A method of a class with a vendor parent loses its unused parameter, unless it overrides the vendor.',
                        new UnusedParameterRemover(),
                        ['tests/Fixtures/RefactorTools/RemoveUnusedParameters/ShelfRow.php'],
                    ),
                    new ToolFixtureCase(
                        'A parameter Gate or a trait asks for stays, and so does one handed on by its name.',
                        new UnusedParameterRemover(),
                        [
                            'tests/Fixtures/RefactorTools/RemoveUnusedParameters/ShelfPolicies.php',
                            'tests/Fixtures/RefactorTools/RemoveUnusedParameters/NamesShelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
