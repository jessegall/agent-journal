<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Illuminate\Container\Container;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApi;

/**
 * Writes each model's relation API from its relations: the trait files, the model code that uses them, and removes the
 * generated files no model needs any more. `--check` fails when the API is not current.
 */
final class RelationTraits extends RefactorTool
{
    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [$this->writeRelationApi(...)];
    }

    private function writeRelationApi(CodebaseTree $tree): void
    {
        $expected = RelationApi::expectedFiles();

        foreach ($expected as $path => $file) {
            $tree->textFile($path)->rewriteText($file['code']);
        }

        foreach (RelationApi::staleFiles($expected) as $path) {
            $tree->textFile($path)->delete();
        }

        RelationApi::failOnUnboundConstructors();
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests: after the tool runs, every model file and trait holds the code the relation API expects, and every
     * generated file no model needs is deleted.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            public function test_every_expected_file_holds_its_generated_code(): void
            {
                $tree = $this->treeAfterRun();

                foreach (RelationApi::expectedFiles() as $path => $file) {
                    $this->assertSame($file['code'], $tree->codeOf($path), $path);
                }
            }

            public function test_generated_files_no_model_needs_are_deleted(): void
            {
                $tree = $this->treeAfterRun();

                $stale = RelationApi::staleFiles(RelationApi::expectedFiles());

                foreach ($stale as $path) {
                    $this->assertSame('', $tree->codeOf($path), $path);
                }

                $this->addToAssertionCount(1);
            }

            private function treeAfterRun(): CodebaseTree
            {
                $tree = new CodebaseTree([]);

                new RelationTraits()->run($tree, new Committer(false), new Container());

                return $tree;
            }
        };
    }
}
