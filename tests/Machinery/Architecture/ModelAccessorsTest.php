<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Validators\ModelAccessorValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\ModelAnswersToAccessors;
use Tests\Architecture\TestCase;

/**
 * A model answer that takes nothing, changes nothing and answers more than yes or no is a Laravel accessor, and an
 * accessor writes, dispatches, runs and reads no rows. ModelAccessorValidator lists every fault, and
 * php tools/refactor model-answers-to-accessors rewrites the answers.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of app and domain.')]
final class ModelAccessorsTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/ModelAccessors/ReplyAndAccessor.php';

    private const string HOW_TO_FIX = 'Rewrite these with php tools/refactor model-answers-to-accessors --apply: ';

    public function test_every_parameterless_model_reply_is_an_accessor_and_no_accessor_has_a_side_effect(): void
    {
        $output = $this->validateOutput(...self::modelPaths());

        $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
    }

    public function test_replies_that_belong_in_an_accessor_and_accessors_with_side_effects_or_laravels_attribute_are_flagged(): void
    {
        preg_match_all('/\t(?:answer|accessor) (\w+)/', $this->validateOutput(self::FIXTURE), $flagged);

        $this->assertSame(['heading', 'titleWords', 'savedTitle', 'checkedTitle', 'shoutedTitle', 'plainTitle'], $flagged[1]);
    }

    public function test_the_tool_rewrites_the_replies_and_leaves_only_the_accessors_it_cannot_judge(): void
    {
        $tool = ModelAnswersToAccessors::fromArguments([]);
        $lines = implode("\n", self::findingsAfterTool($tool, ModelAccessorValidator::class, [self::FIXTURE]));
        preg_match_all('/\taccessor (\w+)/', $lines, $flagged);

        $this->assertSame(['savedTitle', 'checkedTitle', 'shoutedTitle', 'plainTitle'], $flagged[1]);
        $this->assertStringNotContainsString("\tanswer ", $lines);
    }

    private function validateOutput(string ...$paths): string
    {
        return self::validatorFaults(ModelAccessorValidator::class, ...$paths);
    }
}
