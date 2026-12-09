<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Support\TimeLimits\TimeLimit;

/**
 * A model answer that takes nothing, changes nothing and answers more than yes or no is a Laravel accessor, and an
 * accessor writes, dispatches, runs and reads no rows. tools/refactoring/model-accessors.php lists every fault, and
 * rewrites the answers with --fix.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of app and domain.')]
final class ModelAccessorsTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/ModelAccessors/ReplyAndAccessor.php';

    private const string HOW_TO_FIX = 'Rewrite these with --fix: ';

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

    private function validateOutput(string ...$paths): string
    {
        return self::toolFaults('model-accessors.php', 'modelAccessorFaultsIn', ...$paths);
    }
}
