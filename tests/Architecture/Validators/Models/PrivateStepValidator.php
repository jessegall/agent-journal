<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\GivenDataReader;
use Tests\Architecture\Support\ModelStepReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\PrivateStepInliner;

/**
 * A private method of a model that sets columns for one other method, which then no longer shows what it sets, and a
 * private method that calls fillFromData, which every create and change calls itself. Each fault is "line<TAB>what".
 *
 * @extends CodeValidator<string>
 */
final readonly class PrivateStepValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'private-step:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/GivenDataReader.php'),
            base_path('tests/Architecture/Support/ModelStepReader.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (GivenDataReader::isModel($class)) {
                $faults = [
                    ...$faults,
                    ...self::stepsIn($class),
                    ...self::hiddenTakesIn($class),
                ];
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A create or a change of a model sets its columns itself, however long it gets, and calls fillFromData itself. Put the '
            .'lines of a private step that one method calls back with php tools/refactor private-steps --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new PrivateStepInliner();
    }

    /**
     * The private methods that set columns for one other method.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function stepsIn(Class_ $class): array
    {
        $faults = [];

        foreach (ModelStepReader::stepsCalledOnce($class) as ['method' => $method]) {
            $faults[] = "{$method->getStartLine()}\t{$method->name} sets columns for one method alone";
        }

        return $faults;
    }

    /**
     * The calls of fillFromData in a private method.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function hiddenTakesIn(Class_ $class): array
    {
        $faults = [];

        foreach ($class->getMethods() as $method) {
            $calls = $method->isPrivate() ? NodeIndex::findInstanceOf([$method], MethodCall::class) : [];

            foreach (array_filter($calls, ModelStepReader::takesData(...)) as $call) {
                $faults[] = "{$call->getStartLine()}\t{$method->name} calls fillFromData, which the create or the change calls itself";
            }
        }

        return $faults;
    }

    // ----------[ Tests ]----------

    /**
     * A step of one method and a private call of fillFromData are found; a step two methods share, an assert and a private
     * method that works out a value are not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a step of one method goes back into it',
                        [
                            'tests/Fixtures/PrivateSteps/Cupboard.php',
                        ],
                        [
                            "35\tsetOwner sets columns for one method alone",
                            "44\tsetValues sets columns for one method alone",
                            "53\tlock sets columns for one method alone",
                            "47\tsetValues calls fillFromData, which the create or the change calls itself",
                        ],
                        leftAfterTool: [],
                    ),
                    new FixtureCase(
                        'a shared method that calls fillFromData stays, a shared step, one that only calls, an assert and a value are fine',
                        [
                            'tests/Fixtures/PrivateSteps/Wardrobe.php',
                        ],
                        [
                            "35\ttake calls fillFromData, which the create or the change calls itself",
                        ],
                        leftAfterTool: [
                            "35\ttake calls fillFromData, which the create or the change calls itself",
                        ],
                    ),
                ];
            }
        };
    }
}
