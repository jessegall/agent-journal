<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Tools\Refactoring\PHP\Support\CodebaseTree;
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
}
