<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestsIntoValidators\Tests;

use Tests\Architecture\TestCase;
use Tests\Fixtures\TestsIntoValidators\Engine\SampleTester;
use Tests\Fixtures\TestsIntoValidators\Validators\LineLengthValidator;
use Tools\Refactoring\PHP\Tools\TrailingNulls;

/**
 * A line of a file stays within 120 characters.
 */
final class LineLengthTest extends TestCase
{
    private const string HOW_TO_FIX = 'Break the line at an argument or an operator:';

    private const string FIXTURE = 'tests/Deprecated/Fixtures/TestsIntoValidators/Lines';

    public function test_no_file_has_a_line_past_the_width(): void
    {
        $this->assertNoResults(SampleTester::findingsOf(LineLengthValidator::class), self::HOW_TO_FIX);
    }

    public function test_a_long_line_is_found_in_the_fixture(): void
    {
        $validator = new LineLengthValidator();
        $found = $validator->validate(SampleTester::findingsByFile($validator, [base_path(self::FIXTURE)]));

        $this->assertSame(["3\tline is too long"], $found);
    }

    public function test_the_tool_leaves_the_fixture_clean(): void
    {
        $found = self::findingsAfterTool(new TrailingNulls(), LineLengthValidator::class, [self::FIXTURE]);

        $this->assertSame([], $found);
    }

    public function test_the_fixture_has_a_file(): void
    {
        $this->assertFileExists(base_path(self::FIXTURE));
    }

    private function unusedHelper(): string
    {
        return self::FIXTURE;
    }
}
