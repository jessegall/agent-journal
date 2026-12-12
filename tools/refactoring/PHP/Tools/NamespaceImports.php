<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ImportAliases;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Rewrites each aliased class import (use A\B\C as D) as a namespace import: it imports A\B and writes B\C wherever D
 * stood, in code and in document comments, or names it from the file's own namespace when it lies inside it. An import whose
 * namespace's short name is already taken in the file is left for a hand fix. Takes no arguments.
 */
final class NamespaceImports extends RefactorTool
{
    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->rewriteAliases(...),
        ];
    }

    /**
     * Rewrites the aliased imports of every file that holds one.
     */
    private function rewriteAliases(CodebaseTree $tree): void
    {
        foreach ($tree->files(' as ') as $file) {
            foreach (ImportAliases::aliasedIn($file->statements) as $item) {
                $this->rewrite($file, $item);
            }
        }
    }

    /**
     * Replaces one aliased import with its namespace import and renames every use of the alias.
     */
    private function rewrite(TreeFile $file, UseItem $item): void
    {
        $segments = $item->name->getParts();

        if (count($segments) < 2) {
            return;
        }

        $parent = implode('\\', array_slice($segments, 0, -1));
        $prefix = $this->prefixOf($file, $parent);

        if ($prefix === null) {
            return;
        }

        $isImported = $this->isOutsideFileNamespace($file, $parent);
        $imported = $this->importedNamespaceOf($parent, $prefix);
        $alias = (string) $item->alias;
        $written = $prefix === '' ? $item->name->getLast() : "{$prefix}\\{$item->name->getLast()}";
        $this->renameNames($file, $alias, $written);
        $this->renameInDocumentComments($file, $alias, $written);
        $this->removeImport($file, $item);

        if ($isImported) {
            $file->import($imported);
        }

        $file->markChanged();
    }

    /**
     * How the file names the namespace: empty when it is the file's own, the rest of it when it lies inside the
     * file's own, otherwise its shortest ending whose first word the file leaves free, such as Bus\Contracts when
     * Contracts is taken; none when every ending is taken.
     */
    private function prefixOf(TreeFile $file, string $parent): string|null
    {
        $namespace = $file->namespaceNode()?->name?->toString() ?? '';

        if ($parent === $namespace) {
            return '';
        }

        if ($namespace !== '' && str_starts_with($parent, "{$namespace}\\")) {
            return substr($parent, strlen($namespace) + 1);
        }

        $segments = explode('\\', $parent);

        for ($length = 1; $length < count($segments); $length++) {
            $ending = array_slice($segments, -$length);
            $imported = implode('\\', array_slice($segments, 0, count($segments) - $length + 1));

            if ($this->isFreeFor($file, $ending[0], $imported)) {
                return implode('\\', $ending);
            }
        }

        return null;
    }

    /**
     * Whether the short name is free in the file, or already stands for the namespace.
     */
    private function isFreeFor(TreeFile $file, string $short, string $namespace): bool
    {
        $taken = $file->imports()[strtolower($short)] ?? $namespace;

        return $taken === $namespace && ! $this->declaresClass($file, $short);
    }

    /**
     * The namespace the file imports to write the prefix: the namespace cut after the prefix's first word.
     */
    private function importedNamespaceOf(string $parent, string $prefix): string
    {
        $tail = substr($prefix, strlen(explode('\\', $prefix)[0]));

        return substr($parent, 0, strlen($parent) - strlen($tail));
    }

    /**
     * Whether the file declares a class, interface, trait or enum of the name.
     */
    private function declaresClass(TreeFile $file, string $name): bool
    {
        foreach ($file->nodesOf(ClassLike::class) as $class) {
            if (strcasecmp((string) $class->name, $name) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Writes the new name for every name in the code that starts with the alias.
     */
    private function renameNames(TreeFile $file, string $alias, string $written): void
    {
        foreach ($file->find(static fn (Node $node): bool => self::isAliasName($node, $alias)) as $name) {
            $rest = array_slice($name->getParts(), 1);
            $file->replace($name, new Name([$written, ...$rest], $name->getAttributes()));
        }
    }

    /**
     * Whether the node is a name in the code, not a fully qualified one, whose first segment is the alias.
     */
    private static function isAliasName(Node $node, string $alias): bool
    {
        $isPlainName = $node instanceof Name && ! $node instanceof FullyQualified;

        return $isPlainName && strcasecmp($node->getFirst(), $alias) === 0;
    }

    /**
     * Writes the new name for the alias in every document comment of the file.
     */
    private function renameInDocumentComments(TreeFile $file, string $alias, string $written): void
    {
        $pattern = '/(?<![\\\\\\w$])'.preg_quote($alias, '/').'\\b/';

        foreach ($file->find(static fn (Node $node): bool => $node->getDocComment() !== null) as $node) {
            $comment = $node->getDocComment();
            $text = (string) preg_replace($pattern, $written, $comment->getText());

            if ($text !== $comment->getText()) {
                $node->setDocComment(new Doc($text));
            }
        }
    }

    /**
     * Takes the aliased import out of its use statement, and the statement out of the file when it held only that.
     */
    private function removeImport(TreeFile $file, UseItem $item): void
    {
        foreach ($file->nodesOf(Use_::class) as $use) {
            $kept = array_values(array_filter($use->uses, static fn (UseItem $other): bool => $other !== $item));

            if (count($kept) === count($use->uses)) {
                continue;
            }

            if ($kept === []) {
                $this->removeStatement($file, $use);
            } else {
                $use->uses = $kept;
            }
        }
    }

    /**
     * Removes the use statement from the file's namespace or top level.
     */
    private function removeStatement(TreeFile $file, Use_ $use): void
    {
        $namespace = $file->namespaceNode();

        if ($namespace === null) {
            $file->statements = array_values(array_filter($file->statements, static fn (Node $statement): bool => $statement !== $use));

            return;
        }

        $namespace->stmts = array_values(array_filter($namespace->stmts, static fn (Node $statement): bool => $statement !== $use));
    }

    /**
     * Whether the namespace lies outside the file's own, so the file imports it.
     */
    private function isOutsideFileNamespace(TreeFile $file, string $parent): bool
    {
        $namespace = $file->namespaceNode()?->name?->toString() ?? '';
        $isOwn = $parent === $namespace || str_starts_with($parent, "{$namespace}\\");

        return $namespace === '' || ! $isOwn;
    }

    // ----------[ Tests ]----------

    /**
     * Each aliased import becomes a namespace import, and its uses in code and document comments follow.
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
                return [
                    new ToolFixtureCase(
                        'Each alias becomes its namespace and class, in code and in document comments.',
                        new NamespaceImports(),
                        [
                            'tests/Fixtures/RefactorTools/NamespaceImports/Aliased.php',
                            'tests/Fixtures/RefactorTools/NamespaceImports/Contracts/Greeting.php',
                        ],
                    ),
                ];
            }
        };
    }
}
