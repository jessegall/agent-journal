<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\TimeTextReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what TimeTextValidator finds: drops the call that turns the time into a text, so the column is given the time.
 * Run as php tools/refactor time-texts [--apply].
 */
final class TimeTextWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such an assignment.
     */
    private const array MENTIONS = [
        'toIso8601String',
        '->format(',
        'toDateString',
        'toDateTimeString',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->giveTimes(...),
        ];
    }

    /**
     * Gives each time column the time in place of its text.
     */
    private function giveTimes(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (TimeTextReader::textsIn($class) as [$assign, $text]) {
                    $assign->expr = $text->var;

                    $file->markChanged();
                }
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
                        'a time column given a text is given the time',
                        new TimeTextWriter(),
                        [
                            'tests/Fixtures/RefactorTools/TimeTexts/Lease.php',
                        ],
                    ),
                ];
            }
        };
    }
}
