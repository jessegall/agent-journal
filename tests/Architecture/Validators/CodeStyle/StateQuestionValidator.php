<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\StateQuestionReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\StateQuestionWriter;

/**
 * A yes-or-no built from two or more conditions on the object's own state, alone or with values the method has, is a
 * private method named after it, never a local. Each fault is "line<TAB>Class::method $local".
 *
 * @extends CodeValidator<string>
 */
final readonly class StateQuestionValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'state-questions:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            foreach ($class->getMethods() as $method) {
                foreach (StateQuestionReader::questionsIn($method) as [$statement, , $name]) {
                    $faults[] = "{$statement->getStartLine()}\t{$class->name}::{$method->name} \${$name}";
                }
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
        return 'Make each yes-or-no on the object\'s own state a private method named after it: php tools/refactor '
            .'state-questions --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new StateQuestionWriter();
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'an answer on the object alone and one with given values are found; one on given values alone and a single condition are not',
                        [
                            'tests/Fixtures/StateQuestions',
                        ],
                        [
                            "20\tLamp::label \$isBright",
                            "27\tLamp::matches \$isSame",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
