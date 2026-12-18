<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\None;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\CallTargetReader;
use Tests\Architecture\Validators\CodeStyle\NoneArgumentValidator;
use Tests\Architecture\Validators\CodeStyle\OptionParameterValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Puts each method's Option parameters after its other ones, before a Data it takes last, and gives the Options at the
 * end a default of new None(), with the same defaults on every override. Arguments move with their parameters at
 * every call, so a method is reordered only where all its calls are found: a constructor or static method of a final
 * class, and a private method. A method passed on as a callable, or called with spread arguments, is left for a hand
 * fix.
 */
final class OptionDefaultWriter extends RefactorTool
{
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
                $key = CallTargetReader::targetOf($class, $method->name->toString());
                $orders[$key] ??= [$file, $method, $class];
            }

            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (CallTargetReader::callsIn($class) as [$target, $call]) {
                    $calls[$target][] = [$file, $call];
                }
            }
        }

        foreach ($orders as $key => [$file, $method, $class]) {
            $this->rewriteMethod($tree, $file, $method, $class, $calls[$key] ?? []);
        }

        $this->defaultOverrides($tree);
    }

    /**
     * Gives each override of a method that got its defaults the same defaults, as PHP refuses an override that asks for
     * a value its parent lets a caller leave out.
     */
    private function defaultOverrides(CodebaseTree $tree): void
    {
        $defaulted = [];

        foreach ($tree->files() as $file) {
            foreach (NoneArgumentValidator::defaultsIn($file->statements) as $target => $positions) {
                [$class, $name] = explode('::', $target);
                $defaulted[] = [$class, $name, $positions];
            }
        }

        foreach ($tree->files() as $file) {
            foreach ($file->nodesOf(ClassLike::class) as $class) {
                $className = $class->namespacedName?->toString();

                if ($className === null) {
                    continue;
                }

                foreach ($class->getMethods() as $method) {
                    foreach ($defaulted as [$parent, $name, $positions]) {
                        $isOverride = $method->name->toLowerString() === $name && in_array($parent, $this->ancestorsOf($tree, $className), true);

                        if ($isOverride) {
                            $this->defaultPositions($file, $method, $positions);
                        }
                    }
                }
            }
        }
    }

    /**
     * The classes and interfaces the class extends or implements, read from the tree and never loaded, as a class whose
     * override does not fit yet cannot be loaded.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $className
     * @return list<string>
     */
    private function ancestorsOf(CodebaseTree $tree, string $className): array
    {
        $declaration = $tree->classDeclaration($className);
        $parents = match (true) {
            $declaration instanceof Class_ => [...($declaration->extends === null ? [] : [$declaration->extends]), ...$declaration->implements],
            $declaration instanceof Interface_ => $declaration->extends,
            default => [],
        };
        $ancestors = [];

        foreach ($parents as $parent) {
            $parentName = $parent->getAttribute('resolvedName', $parent)->toString();
            $ancestors = [...$ancestors, $parentName, ...$this->ancestorsOf($tree, $parentName)];
        }

        return $ancestors;
    }

    /**
     * Gives each Option at the places a default of new None().
     *
     * @param  TreeFile  $file
     * @param  ClassMethod  $method
     * @param  list<int>  $positions
     */
    private function defaultPositions(TreeFile $file, ClassMethod $method, array $positions): void
    {
        foreach ($positions as $position) {
            $parameter = $method->params[$position] ?? null;

            if ($parameter !== null && OptionParameterValidator::isOption($parameter) && $parameter->default === null) {
                $parameter->default = new New_(new Name('None', ['resolvedName' => new FullyQualified(None::class)]));

                $file->import(None::class);
                $file->markChanged();
            }
        }
    }

    /**
     * Reorders one method and its calls, or only gives its last Options their default when no move is needed.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  ClassMethod  $method
     * @param  string  $class
     * @param  list<array{TreeFile, New_|StaticCall|MethodCall}>  $calls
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
                self::reorderArguments($call, $method, $order);

                $callFile->markChanged();
            }
        }

        $file->markChanged();

        if (! self::endsWithData($method)) {
            $this->defaultPositions($file, $method, self::lastOptionPositionsOf($method));
        }
    }

    /**
     * The new order of the method's parameters, by their old places: the others, then the Options, then a Data it takes
     * last.
     *
     * @param  ClassMethod  $method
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
     * @param  CodebaseTree  $tree
     * @param  ClassMethod  $method
     * @param  string  $class
     * @param  list<array{TreeFile, New_|StaticCall|MethodCall}>  $calls
     */
    private function canReorder(CodebaseTree $tree, ClassMethod $method, string $class, array $calls): bool
    {
        $declaration = $tree->classDeclaration($class);
        $isFinal = $declaration instanceof Class_ && $declaration->isFinal();
        $isReachable = $method->isPrivate() || ($isFinal && ($method->isStatic() || $method->name->toString() === CallTargetReader::CONSTRUCTOR));

        foreach ($calls as [, $call]) {
            if ($call->isFirstClassCallable() || array_any($call->getArgs(), static fn (Arg $argument): bool => $argument->unpack)) {
                return false;
            }
        }

        return $isReachable;
    }

    /**
     * The places of the Options at the end of the method.
     *
     * @param  ClassMethod  $method
     * @return list<int>
     */
    private static function lastOptionPositionsOf(ClassMethod $method): array
    {
        $positions = [];

        for ($position = count($method->params) - 1; $position >= 0 && OptionParameterValidator::isOption($method->params[$position]); $position--) {
            $positions[] = $position;
        }

        return $positions;
    }

    /**
     * Puts the call's arguments in the new order: each given argument goes to its parameter's new place, and stays
     * positional while every place before it is filled, else it is written as a named argument.
     *
     * @param  New_|StaticCall|MethodCall  $call
     * @param  ClassMethod  $method
     * @param  list<int>  $order
     */
    private static function reorderArguments(New_|StaticCall|MethodCall $call, ClassMethod $method, array $order): void
    {
        $arguments = $call->getArgs();
        $positional = array_values(array_filter($arguments, static fn (Arg $argument): bool => $argument->name === null));
        $named = array_values(array_filter($arguments, static fn (Arg $argument): bool => $argument->name !== null));
        $placed = [];

        foreach ($order as $new => $old) {
            if (isset($positional[$old])) {
                $placed[$new] = $positional[$old];
            }
        }

        $call->args = [...self::placedArguments($placed, $method), ...$named];
    }

    /**
     * The placed arguments in the order of their new places: positional up to the first place left empty, named after.
     *
     * @param  array<int, Arg>  $placed
     * @param  ClassMethod  $method  with its parameters in their new order
     * @return list<Arg>
     */
    private static function placedArguments(array $placed, ClassMethod $method): array
    {
        ksort($placed);

        $arguments = [];
        $isPositional = true;

        foreach ($placed as $new => $argument) {
            $isPositional = $isPositional && $new === count($arguments);

            if (! $isPositional) {
                $argument = new Arg($argument->value, name: new Identifier(self::nameOf($method->params[$new])));
            }

            $arguments[] = $argument;
        }

        return $arguments;
    }

    /**
     * The parameter's name without its dollar sign.
     */
    private static function nameOf(Param $parameter): string
    {
        $variable = $parameter->var;

        return $variable instanceof Variable && is_string($variable->name) ? $variable->name : '';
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
                        'Options move after the other parameters with their arguments and get new None(), on the overrides too; a public method of a class that is not final keeps its order',
                        new OptionDefaultWriter(),
                        [
                            'tests/Fixtures/RefactorTools/OptionDefaults/Lamp.php',
                            'tests/Fixtures/RefactorTools/OptionDefaults/LampData.php',
                            'tests/Fixtures/RefactorTools/OptionDefaults/Shop.php',
                            'tests/Fixtures/RefactorTools/OptionDefaults/Kiosk.php',
                        ],
                    ),
                ];
            }
        };
    }
}
