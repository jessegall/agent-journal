<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;
use PhpParser\Node;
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
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\CallTargetReader;
use Tests\Architecture\Validators\CodeStyle\NoneArgumentValidator;
use Tests\Architecture\Validators\CodeStyle\OptionParameterValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Puts each method's Option parameters last, before a Data it takes last, defaulting to new None() on every override,
 * and moves the arguments at every call. A method whose calls cannot all be found, passed as a callable or called with
 * spread arguments, is left for a hand fix.
 */
final class OptionDefaultWriter extends RefactorTool
{
    /**
     * The project's types and what each stands below, built once per run.
     */
    private TypeFamilyIndex $types;

    /**
     * The word each misplaced method's calls write, by the method a call names.
     *
     * @var array<string, string>
     */
    private array $callWords = [];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->nameMisplacedMethods(...),
            $this->moveMisplacedMethods(...),
            $this->defaultOverrides(...),
        ];
    }

    /**
     * Names the methods whose Options are out of place, with the word each one's calls write.
     */
    private function nameMisplacedMethods(CodebaseTree $tree): void
    {
        $this->types = new TypeFamilyIndex($tree);
        $this->callWords = [];

        foreach ($tree->files(['Option']) as $file) {
            foreach ($this->misplacedOf($file) as $key => [, $method, $class]) {
                $this->callWords[$key] = self::wordOfCalls($method, $class);
            }
        }
    }

    /**
     * Reorders and defaults the named methods with their calls, read in one pass from the files that write their words,
     * so each file is changed through one copy.
     */
    private function moveMisplacedMethods(CodebaseTree $tree): void
    {
        $orders = [];
        $calls = [];
        $words = array_values(array_unique($this->callWords));

        foreach ($words === [] ? [] : $tree->files($words) as $file) {
            $orders += $this->misplacedOf($file);

            foreach ($file->nodesOf(ClassLike::class) as $class) {
                foreach (CallTargetReader::callsIn($class) as [$target, $call]) {
                    $calls[$target][] = [
                        $file,
                        $call,
                    ];
                }
            }
        }

        foreach ($orders as $key => [$file, $method, $class]) {
            $this->rewriteMethod($tree, $file, $method, $class, $calls[$key] ?? []);
        }
    }

    /**
     * The methods of the file whose Options are out of place, by the method a call names.
     *
     * @param  TreeFile  $file
     * @return array<string, array{TreeFile, ClassMethod, string}>
     */
    private function misplacedOf(TreeFile $file): array
    {
        $found = [];

        foreach (OptionParameterValidator::misplacedIn($file->statements, $this->isValueClass(...)) as [$class, $method]) {
            $found[CallTargetReader::targetOf($class, $method->name->toString())] = [
                $file,
                $method,
                $class,
            ];
        }

        return $found;
    }

    /**
     * The word a call of the method writes: its name, or the short name of its class for a constructor.
     */
    private static function wordOfCalls(ClassMethod $method, string $class): string
    {
        $name = $method->name->toString();

        if ($name === CallTargetReader::CONSTRUCTOR) {
            return new Name($class)->getLast();
        }

        return $name;
    }

    /**
     * Gives each override of a method that has defaults the same defaults, as PHP refuses an override that asks for a
     * value its parent lets a caller leave out. Only files with a type that extends or implements another and declares
     * a method of such a name are read.
     */
    private function defaultOverrides(CodebaseTree $tree): void
    {
        $defaultedByName = [];

        foreach ($tree->files(['None']) as $file) {
            foreach (NoneArgumentValidator::defaultsIn($file->statements) as $target => $positions) {
                [$parent, $name] = explode('::', $target);

                $defaultedByName[$name][] = [
                    $parent,
                    $positions,
                ];
            }
        }

        $holdsOverride = self::holdsOverrideOf(?, $defaultedByName);
        $parentNames = [];

        foreach ($defaultedByName as $defaults) {
            foreach ($defaults as [$parent]) {
                if (Option::fromText($parent)->isDefined()) {
                    $parentNames[] = new Name($parent)->getLast();
                }
            }
        }

        foreach ($parentNames === [] ? [] : $tree->files(array_values(array_unique($parentNames)), $holdsOverride) as $file) {
            foreach ($file->nodesOf(ClassLike::class) as $class) {
                $ancestors = $this->types->ancestorsOfDeclaration($class);

                foreach ($class->getMethods() as $method) {
                    foreach ($defaultedByName[$method->name->toLowerString()] ?? [] as [$parent, $positions]) {
                        if (in_array($parent, $ancestors, true)) {
                            $this->defaultPositions($file, $method, $positions);
                        }
                    }
                }
            }
        }
    }

    /**
     * Whether the parsed statements hold a type that extends or implements another and declares a method of one of the
     * names.
     *
     * @param  array<Node>  $statements
     * @param  array<string, mixed>  $names
     * @return bool
     */
    private static function holdsOverrideOf(array $statements, array $names): bool
    {
        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            $isChild = $class->extends !== null || $class->implements !== [];

            if ($isChild && array_any($class->getMethods(), static fn (ClassMethod $method): bool => isset($names[$method->name->toLowerString()]))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the class is a value built from arrays, read from the index of the tree.
     */
    private function isValueClass(string $class): bool
    {
        return array_any(OptionParameterValidator::valueBases(), $this->types->isBelow($class, ?));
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
        $order = $this->orderOf($method);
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

        if (! $this->endsWithData($method)) {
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
    private function orderOf(ClassMethod $method): array
    {
        $count = count($method->params);
        $kept = $this->endsWithData($method) ? $count - 1 : $count;
        $positions = $kept > 0 ? range(0, $kept - 1) : [];
        $data = $kept < $count ? [$kept] : [];
        $plain = array_values(array_filter($positions, static fn (int $position): bool => ! OptionParameterValidator::isOption($method->params[$position])));
        $options = array_values(array_diff($positions, $plain));

        return [
            ...$plain,
            ...$options,
            ...$data,
        ];
    }

    /**
     * Whether the method's last parameter is a Data, which keeps its place.
     */
    private function endsWithData(ClassMethod $method): bool
    {
        $last = end($method->params);

        return $last !== false && ! OptionParameterValidator::isOption($last) && OptionParameterValidator::isValue($last, $this->isValueClass(...));
    }

    /**
     * Whether every call of the method is known and plain: a final class's constructor or static method, or a private
     * method, never passed on as a callable or called with spread arguments.
     *
     * @param  CodebaseTree  $tree
     * @param  ClassMethod  $method
     * @param  string  $class
     * @param  list<array{TreeFile, New_|StaticCall|MethodCall}>  $calls
     * @return bool
     */
    private function canReorder(CodebaseTree $tree, ClassMethod $method, string $class, array $calls): bool
    {
        $declaration = $tree->classDeclaration($class);
        $isFinal = $declaration instanceof Class_ && $declaration->isFinal();
        $isReachable = $method->isPrivate() || ($isFinal && ($method->isStatic() || $method->name->toString() === CallTargetReader::CONSTRUCTOR));

        foreach ($calls as [, $call]) {
            if ($call->isPartialFunctionApplication() || array_any($call->getArgs(), static fn (Arg $argument): bool => $argument->unpack)) {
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

        $call->args = [
            ...self::placedArguments($placed, $method),
            ...$named,
        ];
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
                foreach (self::nameOf($method->params[$new]) as $name) {
                    $argument = new Arg($argument->value, name: new Identifier($name));
                }
            }

            $arguments[] = $argument;
        }

        return $arguments;
    }

    /**
     * The parameter's name without its dollar sign; none for a name the code works out.
     *
     * @param  Param  $parameter
     * @return Option<string>
     */
    private static function nameOf(Param $parameter): Option
    {
        $variable = $parameter->var;

        if ($variable instanceof Variable && is_string($variable->name)) {
            return new Some($variable->name);
        }

        return new None();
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
