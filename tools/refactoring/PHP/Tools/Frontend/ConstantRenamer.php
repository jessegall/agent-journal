<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Frontend;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ConstantName;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\Vue\ScriptRenamer;
use Tools\Refactoring\PHP\Support\Vue\VueTree;

/**
 * Fixes what ConstantNameValidator finds: writes each constant of a component in capitals, in its script and its template.
 */
final class ConstantRenamer extends RefactorTool
{

    // ----------[ Steps ]----------

    #[Override]
    protected function steps(): array
    {
        return [
            $this->renameConstants(...),
        ];
    }

    private function renameConstants(CodebaseTree $tree): void
    {
        $files = VueTree::of($tree);

        foreach ($files->paths() as $path) {
            $code = $files->codeOf($path);
            $renames = ConstantName::renamesIn($code);

            if ($renames !== []) {
                $files->write($path, new ScriptRenamer($renames)->renamed($code));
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
                        'A constant gets capitals wherever it is used; a key, a field and a text of the same name keep theirs.',
                        new ConstantRenamer(),
                        [
                            'tests/Fixtures/RefactorTools/ConstantNames/resources/js/components/list/NoteMarks.vue',
                        ],
                    ),
                ];
            }
        };
    }
}
