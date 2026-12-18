<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ForwardingClosureReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what ForwardingClosureValidator finds: each arrow function that only passes its parameters on becomes the
 * call with ? in their place, or with ... when it takes only them. Run as php tools/refactor partial-calls [--apply].
 */
final class PartialCallWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a closure.
     */
    private const array MENTIONS = [
        'fn (',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writePartialCalls(...),
        ];
    }

    /**
     * Replaces every such closure with its call.
     */
    private function writePartialCalls(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach (ForwardingClosureReader::closuresIn($file->statements) as [$closure, $call]) {
                $file->replace($closure, $call);
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a closure that only passes its parameters on becomes its partial call',
                        new PartialCallWriter(),
                        [
                            'tests/Fixtures/RefactorTools/PartialCalls/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
