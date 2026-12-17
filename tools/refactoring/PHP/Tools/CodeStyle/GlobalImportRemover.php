<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\GlobalImportValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what GlobalImportValidator finds: in a file without a namespace, an import of a global class goes and the class
 * is written from the root, as \stdClass. Takes no arguments.
 */
final class GlobalImportRemover extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->removeGlobalImports(...),
        ];
    }

    /**
     * Drops each global import of a file without a namespace and writes the class it named from the root.
     */
    private function removeGlobalImports(CodebaseTree $tree): void
    {
        foreach ($tree->files(['use ']) as $file) {
            $imports = GlobalImportValidator::globalImportsIn($file->statements);

            if ($imports === []) {
                continue;
            }

            $classes = array_map(self::classOf(...), $imports);

            $file->statements = array_values(array_filter(array_map(self::withoutGlobalImports(...), $file->statements)));

            self::writeFromRoot($file, $classes);

            $file->markChanged();
        }
    }

    /**
     * The statement without its global imports; null for an import statement left with none.
     */
    private static function withoutGlobalImports(Stmt $statement): Stmt|null
    {
        if (! $statement instanceof Use_) {
            return $statement;
        }

        $statement->uses = array_values(array_filter($statement->uses, self::isNamespaced(...)));

        if ($statement->uses === []) {
            return null;
        }

        return $statement;
    }

    /**
     * Writes every name of the classes in the file from the root.
     *
     * @param  TreeFile  $file
     * @param  list<string>  $classes
     */
    private static function writeFromRoot(TreeFile $file, array $classes): void
    {
        foreach ($file->nodesOf(Name::class) as $name) {
            if ($name instanceof FullyQualified || ! in_array($name->toString(), $classes, true)) {
                continue;
            }

            $file->replace($name, new FullyQualified($name->toString()));
        }
    }

    /**
     * Whether the import names a class inside a namespace.
     */
    private static function isNamespaced(UseItem $item): bool
    {
        return count($item->name->getParts()) > 1;
    }

    /**
     * The class an import names.
     */
    private static function classOf(UseItem $item): string
    {
        return $item->name->toString();
    }

    // ----------[ Tests ]----------

    /**
     * The global import goes and its class is written from the root; the other import stays.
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
                        'A global class is written from the root in a file without a namespace.',
                        new GlobalImportRemover(),
                        [
                            'tests/Fixtures/RefactorTools/GlobalImportRemover/migration.php',
                        ],
                    ),
                ];
            }
        };
    }
}
