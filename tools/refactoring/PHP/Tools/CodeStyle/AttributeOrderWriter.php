<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\AttributeOrderValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what AttributeOrderValidator finds: stacks each run of attributes shortest first. A file an earlier tool of
 * the run changed is left for the next run, since its tree's places no longer match its code.
 */
final class AttributeOrderWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->orderAttributes(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function orderAttributes(CodebaseTree $tree): void
    {
        foreach ($tree->files('#[') as $file) {
            if ($file->committedCode() !== $file->code) {
                continue;
            }

            $code = $file->code;
            $runs = AttributeOrderValidator::unorderedRunsIn($file->statements, $code);

            usort($runs, static fn (array $first, array $second): int => $second['start'] <=> $first['start']);

            foreach ($runs as $run) {
                $code = substr($code, 0, $run['start']).$run['ordered'].substr($code, $run['end']);
            }

            $file->rewriteText($code);
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: stacked attributes stand shortest first.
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
                        'stacked attributes stand shortest first',
                        new AttributeOrderWriter(),
                        [
                            'tests/Fixtures/RefactorTools/AttributeOrders/Mark.php',
                        ],
                    ),
                ];
            }
        };
    }
}
