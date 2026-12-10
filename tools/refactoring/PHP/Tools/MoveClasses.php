<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use PhpParser\Node\Stmt\ClassLike;
use Tools\Refactoring\PHP\Steps\DropUnusedImports;
use Tools\Refactoring\PHP\Steps\MoveClassesStep;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Exceptions\ClassMoveRefused;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TakesArguments;

/**
 * Moves or renames classes with every reference, their files and the comments and strings that name them: given as
 * `Old New` pairs, or lines `Old New # why` of a --list file. A new name without a namespace renames the class in its
 * own namespace, and a pair `Old\Space\* New\Space\*` moves every class declared under the old namespace.
 */
final class MoveClasses extends RefactorTool implements TakesArguments
{
    /**
     * The end of a name that stands for every class under a namespace.
     */
    private const string EVERY_CLASS = '\\*';

    // ----------[ Steps ]----------

    /**
     * @param  array<string, string>  $moves  old full class name to new full class name
     */
    public function __construct(private readonly array $moves, private readonly string $root) {}

    public static function fromArguments(array $arguments): static
    {
        $words = [];

        foreach ($arguments as $argument) {
            $line = trim(explode('#', $argument, 2)[0]);
            array_push($words, ...array_values(array_filter(explode(' ', $line))));
        }

        if (count($words) % 2 !== 0 || $words === []) {
            throw ClassMoveRefused::unpaired($words);
        }

        $moves = [];

        foreach (array_chunk($words, 2) as [$old, $new]) {
            $old = ltrim($old, '\\');
            $new = ltrim($new, '\\');
            $moves[$old] = str_contains($new, '\\') ? $new : ClassNameText::namespaceOf($old).'\\'.$new;
        }

        return new self($moves, dirname(__DIR__, 4));
    }

    protected function steps(): array
    {
        return [
            $this->moveClasses(...),
            DropUnusedImports::class,
        ];
    }

    private function moveClasses(CodebaseTree $tree): void
    {
        $moves = [];

        foreach ($this->moves as $old => $new) {
            $moves = [...$moves, ...self::expanded($tree, $old, $new)];
        }

        new MoveClassesStep($moves, $this->root)($tree);
    }

    /**
     * The one move, or, for a namespace pair, a move of every class declared under the old namespace.
     *
     * @return array<string, string>
     */
    private static function expanded(CodebaseTree $tree, string $old, string $new): array
    {
        if (! str_ends_with($old, self::EVERY_CLASS)) {
            return [$old => $new];
        }

        $from = substr($old, 0, -1);
        $to = substr($new, 0, -1);
        $moves = [];

        foreach ($tree->nodesOf(ClassLike::class, $from) as [, $class]) {
            $name = $class->namespacedName?->toString() ?? '';

            if (str_starts_with($name, $from)) {
                $moves[$name] = $to.substr($name, strlen($from));
            }
        }

        return $moves;
    }
}
