<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Comment;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;

/**
 * Takes a parameter out of a class's constructor, with its argument wherever the class is built.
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

                        $removed[] = [
                            $file,
                            $class,
                            $parameter,
                        ];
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
     * Removes the parameter's argument from every new of the class.
     */
    private static function dropArguments(CodebaseTree $tree, string $className, int $position, string $name): void
    {
        foreach ($tree->files([$className]) as $file) {
            foreach ($file->find(static fn ($node): bool => $node instanceof New_ && $node->class instanceof Name && $node->class->getLast() === $className) as $new) {
                if ($new instanceof New_ && self::dropArgument($new, $position, $name)) {
                    $file->markChanged();
                }
            }
        }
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
     * Removes the argument for the property: the named one, or the one at its place.
     */
    private static function dropArgument(New_ $new, int $position, string $property): bool
    {
        foreach ($new->args as $index => $argument) {
            if ($argument instanceof Arg && $argument->name?->toString() === $property) {
                array_splice($new->args, $index, 1);

                return true;
            }
        }

        $isPositional = isset($new->args[$position]) && $new->args[$position] instanceof Arg && $new->args[$position]->name === null;

        if ($isPositional) {
            array_splice($new->args, $position, 1);
        }

        return $isPositional;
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
            $remaining = array_filter($constructor->getComments(), self::isNotDocComment(...));

            $constructor->setAttribute('comments', array_values($remaining));

            return;
        }

        $constructor->setDocComment(new Doc(implode("\n", $lines)));
    }

    /**
     * Whether the comment is a line comment rather than a doc comment.
     */
    private static function isNotDocComment(Comment $comment): bool
    {
        return ! $comment instanceof Doc;
    }
}
