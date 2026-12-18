<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\NegativeQuestionReader;
use Tests\Architecture\Support\RedundantConditionReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\PositiveQuestionWriter;

/**
 * A yes-or-no method asks the positive question and its caller negates it: never a method under a negative name whose
 * whole body is a negation. A condition never repeats a check, nor holds one beside its negation. Each fault is
 * "line<TAB>Class::method asks the negative of <positive name>", "line<TAB>Class::method repeats a check" or
 * "line<TAB>Class::method holds a check and its negation".
 *
 * @extends CodeValidator<string>
 */
final readonly class PositiveQuestionValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'positive-questions:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            foreach (NegativeQuestionReader::questionsOf($class) as $question) {
                $method = $question->method;

                $faults[] = "{$method->name->getStartLine()}\t{$class->name}::{$method->name} asks the negative of {$question->positiveName}";
            }

            foreach ($class->getMethods() as $method) {
                foreach (RedundantConditionReader::conditionsIn($method->stmts ?? []) as $condition) {
                    $fault = $condition->isRepeat ? 'repeats a check' : 'holds a check and its negation';

                    $faults[] = "{$condition->chain->getStartLine()}\t{$class->name}::{$method->name} {$fault}";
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
        return 'Name a yes-or-no method for the positive question and let its caller negate it: php tools/refactor '
            .'positive-questions --apply renames a private one and turns its calls around. Drop a check its condition '
            .'already makes, and a check beside its own negation, by hand.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new PositiveQuestionWriter();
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
                        'negative questions whose body is only a negation are found; a positive name, a body that does more and a protected method are not',
                        [
                            'tests/Fixtures/PositiveQuestions/Lamp.php',
                        ],
                        [
                            "44\tLamp::isHidden asks the negative of isVisible",
                            "79\tLamp::isOff asks the negative of isOn",
                            "87\tLamp::isUnlit asks the negative of isLit",
                            "95\tLamp::hasNoBulb asks the negative of hasBulb",
                            "106\tLamp::isOffline asks the negative of isOnline",
                        ],
                        [
                            "44\tLamp::isHidden asks the negative of isVisible",
                            "87\tLamp::isUnlit asks the negative of isLit",
                            "106\tLamp::isOffline asks the negative of isOnline",
                        ],
                    ),
                    new FixtureCase(
                        'a check that stands twice or beside its negation is found; different checks and calls that may answer differently are not',
                        [
                            'tests/Fixtures/PositiveQuestions/Toggle.php',
                        ],
                        [
                            "24\tToggle::canFlip repeats a check",
                            "32\tToggle::isLoose repeats a check",
                            "40\tToggle::isStuck holds a check and its negation",
                            "48\tToggle::isAnyway holds a check and its negation",
                        ],
                        [
                            "24\tToggle::canFlip repeats a check",
                            "32\tToggle::isLoose repeats a check",
                            "40\tToggle::isStuck holds a check and its negation",
                            "48\tToggle::isAnyway holds a check and its negation",
                        ],
                    ),
                ];
            }
        };
    }
}
