<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\LanguageFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what LanguageFileValidator finds: writes every key of a language file out in full, in segments under a divider, with each
 * text on one line however long it is.
 */
final class LanguageFileFormatter extends RefactorTool
{

    // ----------[ Steps ]----------

    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeFlat(...),
        ];
    }

    private function writeFlat(CodebaseTree $tree): void
    {
        foreach ($tree->files('return [') as $file) {
            $written = str_contains($file->path, '/lang/') ? LanguageFile::of($file->statements)->written() : $file->committedCode();

            if ($written !== $file->committedCode()) {
                $file->rewriteText($written);
            }
        }
    }

    // ----------[ Tests ]----------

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
                        'Nested keys are written out, each segment gets its divider, and a broken text becomes one line.',
                        new LanguageFileFormatter(),
                        [
                            'tests/Fixtures/RefactorTools/LanguageFiles/lang/en/notes.php',
                        ],
                    ),
                ];
            }
        };
    }
}
