<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Comment;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;

/**
 * Takes a parameter out of a class's constructor, with its argument wherever the class is built, also as an
 * attribute.
 */
final readonly class ConstructorParameterRemover
{
    /**
     * Removes the parameter and its arguments, and gives each file and class it left with the parameter as it was.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $className
     * @param  string  $name
     * @return list<array{TreeFile, Class_, Param}>
     */
    public static function remove(CodebaseTree $tree, string $className, string $name): array
    {
        $removed = [];
        $position = null;

        foreach ($tree->files([$className]) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $constructor = $class->getMethod('__construct');

                if ($class->name?->toString() !== $className || $constructor === null) {
                    continue;
                }

                foreach (array_values($constructor->params) as $index => $parameter) {
                    if ($parameter->var instanceof Variable && $parameter->var->name === $name) {
                        $position = $index;

                        array_splice($constructor->params, $index, 1);

                        self::dropParameterTag($constructor, $name);
                        self::dropEmptyConstructor($class);

                        $file->markChanged();

                        $removed[] = [$file, $class, $parameter];
                    }
                }
            }
        }

        if ($position !== null) {
            self::dropArguments($tree, $className, $position, $name);
        }

        return $removed;
    }

    /**
     * Removes the parameter's argument from every new of the class and every attribute of it.
     */
    private static function dropArguments(CodebaseTree $tree, string $className, int $position, string $name): void
    {
        foreach ($tree->files([$className]) as $file) {
            foreach (self::callsOf($file, $className) as $call) {
                $index = self::argumentIndexOf($call, $position, $name);

                if ($index !== null) {
                    array_splice($call->args, $index, 1);

                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Every new of the class in the file and every attribute of it.
     *
     * @param  TreeFile  $file
     * @param  string  $className
     * @return list<New_|Attribute>
     */
    private static function callsOf(TreeFile $file, string $className): array
    {
        $calls = [...$file->nodesOf(New_::class), ...$file->nodesOf(Attribute::class)];

        return array_values(array_filter($calls, static fn (New_|Attribute $call): bool => self::buildsClass($call, $className)));
    }

    /**
     * The index of the argument that fills the parameter: the one named for it, or the one at its place; null when the
     * call leaves it out.
     */
    private static function argumentIndexOf(New_|Attribute $call, int $position, string $parameter): int|null
    {
        foreach ($call->args as $index => $argument) {
            if ($argument instanceof Arg && $argument->name?->toString() === $parameter) {
                return $index;
            }
        }

        $placed = $call->args[$position] ?? null;

        if ($placed instanceof Arg && $placed->name === null) {
            return $position;
        }

        return null;
    }

    /**
     * Whether the new or the attribute builds an object of the class.
     */
    private static function buildsClass(New_|Attribute $call, string $className): bool
    {
        $class = $call instanceof Attribute ? $call->name : $call->class;

        return $class instanceof Name && $class->getLast() === $className;
    }

    /**
     * Removes the command's constructor when it has no parameter left.
     */
    private static function dropEmptyConstructor(Class_ $class): void
    {
        $constructor = $class->getMethod('__construct');

        if ($constructor === null || $constructor->params !== []) {
            return;
        }

        $class->stmts = array_values(array_filter($class->stmts, static fn ($statement): bool => $statement !== $constructor));
    }

    /**
     * Removes the parameter's @param line from the method's doc comment, and the comment when nothing is left.
     */
    public static function dropParameterTag(Node $constructor, string $property): void
    {
        $document = $constructor->getDocComment();

        if ($document === null) {
            return;
        }

        $lines = array_filter(explode("\n", $document->getText()), static fn (string $line): bool => ! str_contains($line, "\${$property} ") && ! str_ends_with(rtrim($line), "\${$property}"));
        $isEmpty = array_filter($lines, static fn (string $line): bool => preg_match('/^\s*\/?\*+\/?\s*$/', $line) !== 1) === [];

        if ($isEmpty) {
            $remaining = array_filter($constructor->getComments(), self::isPlainComment(...));

            $constructor->setAttribute('comments', array_values($remaining));

            return;
        }

        $constructor->setDocComment(new Doc(implode("\n", $lines)));
    }

    /**
     * Whether the comment is a line comment rather than a doc comment.
     */
    private static function isPlainComment(Comment $comment): bool
    {
        return ! $comment instanceof Doc;
    }
}
