<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ReturnedCallLayout;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ReadsEveryFile;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Puts each returned or yielded call on one line when it fits in 120 characters with at most five arguments, and the
 * arguments of any other one per line.
 */
final class ReturnedCallWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->layOutCalls(...),
        ];
    }

    /**
     * Rewrites each returned or yielded call that stands the wrong way, the last of a file first, so the places of the
     * calls before it hold.
     */
    #[ReadsEveryFile('it lays out every PHP file')]
    private function layOutCalls(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            if ($file->committedCode() !== $file->code) {
                continue;
            }

            $code = $file->committedCode();
            $changes = ReturnedCallLayout::changesIn($code, $file->statements);

            foreach (array_reverse($changes) as $change) {
                $code = substr_replace($code, $change['text'], $change['start'], $change['end'] - $change['start']);
            }

            if ($changes !== []) {
                $file->rewriteText($code);
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * A wrapped call that fits is joined, a call of many arguments is wrapped, and what cannot change stays.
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
                        'a wrapped call that fits is joined and a call of many arguments is wrapped',
                        new ReturnedCallWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ReturnedCalls/Wrapped.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a call too wide for its line, a chain and a call with an array or a closure keep their layout',
                        new ReturnedCallWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ReturnedCalls/Kept.php',
                        ],
                    ),
                ];
            }
        };
    }
}
