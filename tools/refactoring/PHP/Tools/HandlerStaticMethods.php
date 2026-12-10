<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\HandlerStaticMethodsValidator;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what HandlerStaticMethodsTest finds: makes each static method of a handler, its base classes and their traits
 * an instance method, rewrites the self:: and static:: calls to it in those classes to $this->, and drops static from
 * a closure that then reaches $this. A call from any other class is named on stderr for a hand fix.
 */
final class HandlerStaticMethods extends RefactorTool
{
    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->makeInstanceMethods(...),
        ];
    }

    private function makeInstanceMethods(CodebaseTree $tree): void
    {
        $rule = new HandlerStaticMethodsValidator();
        $factsByFile = [];

        foreach ($tree->files() as $file) {
            $factsByFile[$file->path] = $rule->collect(ParsedFile::fromCode($file->path, $file->committedCode()));
        }

        $methodsByType = self::methodsByType(HandlerStaticMethodsValidator::faultsOf($factsByFile));

        if ($methodsByType === []) {
            return;
        }

        $composingTypes = self::composingTypesOf(array_merge(...array_values($factsByFile)));

        foreach ($tree->files() as $file) {
            $this->rewriteFile($file, $methodsByType, $composingTypes);
        }
    }

    /**
     * @param  array<string, list<string>>  $methodsByType
     * @param  array<string, list<string>>  $composingTypes
     */
    private function rewriteFile(TreeFile $file, array $methodsByType, array $composingTypes): void
    {
        $visitor = new class($methodsByType, $composingTypes) extends NodeVisitorAbstract
        {
            public bool $isChanged = false;

            /**
             * @var list<array{string, list<string>}> the type being walked and the methods it reaches
             */
            private array $types = [];

            /**
             * @var list<bool> whether each method being walked stays static
             */
            private array $staticMethods = [];

            private int $attributeDepth = 0;

            /**
             * @var list<string>
             */
            public array $leftForHand = [];

            /**
             * @param  array<string, list<string>>  $methodsByType
             * @param  array<string, list<string>>  $composingTypes
             */
            public function __construct(
                private readonly array $methodsByType,
                private readonly array $composingTypes,
            ) {}

            public function enterNode(Node $node): Node|null
            {
                if ($node instanceof Stmt\Class_ || $node instanceof Stmt\Trait_) {
                    $name = $node->namespacedName?->toString() ?? '';
                    $this->noteOutsideCalls($node);
                    $this->types[] = [
                        $name,
                        $this->methodsReachedFrom($name),
                    ];
                }

                if ($node instanceof Stmt\ClassMethod && $this->types !== []) {
                    $this->enterMethod($node);
                }

                if ($node instanceof Node\Attribute) {
                    $this->attributeDepth++;
                }

                return null;
            }

            public function leaveNode(Node $node): Node|null
            {
                if ($node instanceof Stmt\Class_ || $node instanceof Stmt\Trait_) {
                    array_pop($this->types);
                }

                if ($node instanceof Stmt\ClassMethod && $this->types !== []) {
                    array_pop($this->staticMethods);
                }

                if ($node instanceof Node\Attribute) {
                    $this->attributeDepth--;
                }

                if ($node instanceof Expr\Closure || $node instanceof Expr\ArrowFunction) {
                    $this->dropStaticFromReaching($node);
                }

                if ($node instanceof Expr\StaticCall) {
                    return $this->instanceCall($node);
                }

                return null;
            }

            private function enterMethod(Stmt\ClassMethod $method): void
            {
                [$type] = $this->types[array_key_last($this->types)];
                $rewritten = $this->methodsByType[$type] ?? [];
                $isListed = in_array($method->name->toString(), $rewritten, true);

                $this->staticMethods[] = $method->isStatic() && ! $isListed;

                if ($isListed && $method->isStatic()) {
                    $method->flags &= ~Modifiers::STATIC;
                    $this->isChanged = true;
                }
            }

            private function instanceCall(Expr\StaticCall $call): Expr\MethodCall|null
            {
                if ($this->types === [] || $this->attributeDepth > 0 || ! self::isSelfCall($call)) {
                    return null;
                }

                [, $methods] = $this->types[array_key_last($this->types)];

                if (! in_array($call->name->toString(), $methods, true)) {
                    return null;
                }

                if ($this->staticMethods !== [] && end($this->staticMethods)) {
                    $name = $call->name->toString();

                    $this->leftForHand[] = "{$name} called from a static method at line {$call->getStartLine()}";

                    return null;
                }

                $this->isChanged = true;

                return new Expr\MethodCall(new Expr\Variable('this'), $call->name, $call->args);
            }

            private function dropStaticFromReaching(Expr\Closure|Expr\ArrowFunction $closure): void
            {
                $reachesThis = new NodeFinder()->findFirst([$closure], self::isThis(...)) !== null;

                if ($closure->static && $reachesThis) {
                    $closure->static = false;
                    $this->isChanged = true;
                }
            }

            private function noteOutsideCalls(Stmt\Class_|Stmt\Trait_ $type): void
            {
                foreach (new NodeFinder()->findInstanceOf([$type], Expr\StaticCall::class) as $call) {
                    $class = $call->class instanceof Node\Name ? CodebaseTree::resolvedNameOf($call->class) : '';
                    $method = $call->name instanceof Node\Identifier ? $call->name->toString() : '';

                    if (in_array($method, $this->methodsByType[$class] ?? [], true)) {
                        $this->leftForHand[] = "{$class}::{$method} called statically at line {$call->getStartLine()}";
                    }
                }
            }

            /**
             * @return list<string>
             */
            private function methodsReachedFrom(string $type): array
            {
                $methods = [];

                foreach ($this->composingTypes[$type] ?? [$type] as $composingType) {
                    array_push($methods, ...($this->methodsByType[$composingType] ?? []));
                }

                return array_values(array_unique($methods));
            }

            private static function isSelfCall(Expr\StaticCall $call): bool
            {
                $isNamed = $call->class instanceof Node\Name;
                $isSelfClass = $isNamed && in_array($call->class->toLowerString(), ['self', 'static'], true);

                return $isSelfClass && $call->name instanceof Node\Identifier;
            }

            private static function isThis(Node $node): bool
            {
                return $node instanceof Expr\Variable && $node->name === 'this';
            }
        };

        $traverser = new NodeTraverser($visitor);
        $file->statements = array_values($traverser->traverse($file->statements));

        foreach ($visitor->leftForHand as $note) {
            fwrite(STDERR, "{$file->path}: {$note}\n");
        }

        if ($visitor->isChanged) {
            $file->markChanged();
        }
    }

    /**
     * @param  list<string>  $faults  each "Class::method"
     * @return array<string, list<string>>
     */
    private static function methodsByType(array $faults): array
    {
        $methodsByType = [];

        foreach ($faults as $fault) {
            [$type, $method] = explode('::', $fault);
            $methodsByType[$type][] = $method;
        }

        return $methodsByType;
    }

    /**
     * Every class and trait that extends, uses or is a handler, with the classes and traits it is made of.
     *
     * @param  list<string>  $facts
     * @return array<string, list<string>>
     */
    private static function composingTypesOf(array $facts): array
    {
        $parents = [];
        $traits = [];
        $handlers = [];

        foreach ($facts as $fact) {
            $words = explode(' ', $fact);

            match ($words[0]) {
                'extends' => $parents[$words[1]] = $words[2],
                'uses' => $traits[$words[1]][] = $words[2],
                'handler' => $handlers[$words[1]] = true,
                default => null,
            };
        }

        $types = array_unique([...array_keys($parents), ...array_keys($traits), ...array_keys($handlers)]);
        $madeOf = [];

        foreach ($types as $type) {
            $madeOf[$type] = self::madeOf($type, $parents, $traits);
        }

        return $madeOf;
    }

    /**
     * The type, the classes it extends and every trait any of them uses, through traits that use traits.
     *
     * @param  array<string, string>  $parents
     * @param  array<string, list<string>>  $traits
     * @return list<string>
     */
    private static function madeOf(string $type, array $parents, array $traits): array
    {
        $found = [];
        $pending = [$type];

        while ($pending !== []) {
            $current = array_pop($pending);

            if (isset($found[$current])) {
                continue;
            }

            $found[$current] = true;
            array_push($pending, ...($traits[$current] ?? []));

            if (isset($parents[$current])) {
                $pending[] = $parents[$current];
            }
        }

        return array_keys($found);
    }

    // ----------[ Tests ]----------

    /**
     * A handler's static method becomes an instance method with its calls and closures following, a static method of the
     * base class a handler extends too, and a class that is no handler is left alone; nothing is written.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                $folder = 'tests/Fixtures/RefactorTools/HandlerStaticMethods/';

                return [
                    new ToolFixtureCase(
                        'a static method of a handler becomes an instance method and its calls follow',
                        new HandlerStaticMethods(),
                        [$folder.'ArchiveHandler.php'],
                    ),
                    new ToolFixtureCase(
                        'a static method of the base class of a handler becomes an instance method too',
                        new HandlerStaticMethods(),
                        [$folder.'BaseHandler.php', $folder.'ChildHandler.php'],
                    ),
                    new ToolFixtureCase(
                        'a class that is no handler keeps its static method',
                        new HandlerStaticMethods(),
                        [$folder.'PlainFormatter.php'],
                    ),
                ];
            }
        };
    }
}
