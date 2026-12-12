<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\HandlerStepSpacing;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what HandlerStepSpacing finds: groups each command handler's steps by blank lines. A file an earlier tool of
 * the run changed is left for the next run.
 */
final class HandlerStepSpacer extends RefactorTool
{
    // ----------[ Steps ]----------

    #[Override]
    protected function steps(): array
    {
        return [
            $this->spaceHandlers(...),
        ];
    }

    private function spaceHandlers(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            if ($file->committedCode() === $file->code) {
                $file->rewriteText(HandlerStepSpacing::formatted($file->code, $file->statements));
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: a handler's steps are grouped by blank lines.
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
                        'a handler\'s steps are grouped by blank lines',
                        new HandlerStepSpacer(),
                        ['tests/Fixtures/RefactorTools/HandlerSteps/UnformattedHandler.php'],
                    ),
                ];
            }
        };
    }
}
