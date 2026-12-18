<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\CallTargetReader;
use Tests\Architecture\Validators\CodeStyle\NoneArgumentValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Leaves out each last new None() of a call whose parameter already defaults to new None(), from the last argument
 * back until one is given or has no such default.
 */
final class NoneArgumentDropper extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->dropNoneArguments(...),
        ];
    }

    /**
     * Drops the None arguments the methods give by default, at every call whose method is known.
     */
    private function dropNoneArguments(CodebaseTree $tree): void
    {
        $defaults = [];

        foreach ($tree->files('= new None()') as $file) {
            $defaults = [
                ...$defaults,
                ...NoneArgumentValidator::defaultsIn($file->statements),
            ];
        }

        foreach ($tree->files(['new None()', 'None::create()']) as $file) {
            foreach ($file->nodesOf(ClassLike::class) as $class) {
                foreach (CallTargetReader::callsIn($class) as [$target, $call]) {
                    $nones = NoneArgumentValidator::trailingNonesOf($call);
                    $count = NoneArgumentValidator::droppedCount($nones, $defaults[$target] ?? []);

                    if ($count > 0) {
                        $call->args = array_slice($call->args, 0, count($call->args) - $count);

                        $file->markChanged();
                    }
                }
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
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
                        'the last None arguments a method gives by default are left out; one before a value and one without the default stay',
                        new NoneArgumentDropper(),
                        [
                            'tests/Fixtures/RefactorTools/NoneArguments/Lamp.php',
                        ],
                    ),
                ];
            }
        };
    }
}
