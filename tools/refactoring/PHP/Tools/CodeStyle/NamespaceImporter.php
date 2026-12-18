<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ImportAliasReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\NamespacePrefix;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Rewrites each aliased class import (use A\B\C as D) as a namespace import: it imports A\B and writes B\C wherever D
 * stood, in code and in doc comments, or names it from the file's own namespace when it lies inside it. An import whose
 * namespace's short name is already taken in the file is left for a hand fix. Takes no arguments.
 */
final class NamespaceImporter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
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
            foreach (ImportAliasReader::aliasedIn($file->statements) as $item) {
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
        $prefix = NamespacePrefix::of($file, $parent);

        if ($prefix->isEmpty()) {
            return;
        }

        $words = $prefix->get();
        $isImported = NamespacePrefix::isOutsideFileNamespace($file, $parent);
        $imported = NamespacePrefix::importedNamespaceOf($parent, $words);
        $alias = (string) $item->alias;

        $pieces = [
            ...$words,
            $item->name->getLast(),
        ];

        $written = implode('\\', $pieces);

        $this->renameNames($file, $alias, $written);
        $this->renameInDocumentComments($file, $alias, $written);

        NamespacePrefix::removeImport($file, $item);

        if ($isImported) {
            $file->import($imported);
        }

        $file->markChanged();
    }

    /**
     * Writes the new name for every name in the code that starts with the alias.
     */
    private function renameNames(TreeFile $file, string $alias, string $written): void
    {
        foreach ($file->nodesOf(Name::class) as $name) {
            if (! self::isAliasName($name, $alias)) {
                continue;
            }

            $rest = array_slice($name->getParts(), 1);

            $file->replace($name, new Name([$written, ...$rest], $name->getAttributes()));
        }
    }

    /**
     * Whether the node is a name in the code, not a fully qualified one, whose first part is the alias.
     */
    private static function isAliasName(Node $node, string $alias): bool
    {
        $isPlainName = $node instanceof Name && ! $node instanceof FullyQualified;

        return $isPlainName && strcasecmp($node->getFirst(), $alias) === 0;
    }

    /**
     * Writes the new name for the alias in every doc comment of the file.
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

    // ----------[ Tests ]----------

    /**
     * Each aliased import becomes a namespace import, and its uses in code and doc comments follow.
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
                        'Each alias becomes its namespace and class, in code and in doc comments.',
                        new NamespaceImporter(),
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
