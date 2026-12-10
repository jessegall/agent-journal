<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Validators\SharedPrefixNamesValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\SharedPrefixNames;

/**
 * A parameter drops a leading word its context already says ($profileKey and $profileRevision in a method
 * where nothing else is $key or $revision are $key and $revision). php tools/refactor shared-prefix-names
 * renames each of them.
 */
#[TimeLimit(seconds: 20, reason: 'A cold scan cache parses every PHP file of app and domain.')]
final class SharedPrefixNamesTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/SharedPrefixNames';

    private const string HOW_TO_FIX = 'Rename these with php tools/refactor shared-prefix-names --apply: ';

    public function test_the_tool_leaves_the_fixture_with_nothing_to_find(): void
    {
        $found = self::findingsAfterTool(new SharedPrefixNames(), SharedPrefixNamesValidator::class, [self::FIXTURES]);

        $this->assertSame([], $found);
    }

    public function test_no_parameter_keeps_a_leading_word_its_context_already_says(): void
    {
        $faults = self::validatorFaults(SharedPrefixNamesValidator::class, 'app', 'domain');

        $this->assertNoResults($faults, self::HOW_TO_FIX.$faults);
    }
}
