<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\StandaloneAttributeValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what StandaloneAttributeValidator finds: puts each attribute of a property or promoted parameter on its own
 * line. A file an earlier tool of the run changed is left for the next run.
 */
final class StandaloneAttributeWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->breakAttributeLines(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function breakAttributeLines(CodebaseTree $tree): void
    {
        foreach ($tree->files('#[') as $file) {
            if ($file->committedCode() !== $file->code) {
                continue;
            }

            $code = $file->code;
            $gaps = StandaloneAttributeValidator::sharedLinesIn($file->statements, $code);

            usort($gaps, static fn (array $first, array $second): int => $second['start'] <=> $first['start']);

            foreach ($gaps as $gap) {
                $code = substr($code, 0, $gap['start'])."\n".$gap['indent'].substr($code, $gap['end']);
            }

            $file->rewriteText($code);
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: each attribute of a property or promoted parameter stands on its own line.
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
                        'each attribute of a property or promoted parameter stands on its own line',
                        new StandaloneAttributeWriter(),
                        [
                            'tests/Fixtures/RefactorTools/StandaloneAttributes/Card.php',
                        ],
                    ),
                ];
            }
        };
    }
}
