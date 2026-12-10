<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ArchitectureTestValidator;

/**
 * An architecture test never reads files, parses, reflects, walks a tree, runs a process or matches a pattern over
 * code itself: it asks a validator for the findings and asserts them.
 */
final class ArchitectureTestsThroughValidatorsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ArchitectureTestsThroughValidators';

    public function test_every_architecture_test_asks_a_validator(): void
    {
        $faults = self::faultLines(ArchitectureTester::findingsByFile(
            ArchitectureTestValidator::class,
            [base_path('tests/Architecture')],
        ));

        $this->assertNoResults($faults, 'Move the judging of each test into a validator and let the test only ask it: ');
    }

    public function test_a_test_that_reads_and_parses_is_found_and_one_that_asks_a_validator_is_not(): void
    {
        $findings = self::validatorFindings(ArchitectureTestValidator::class, [
            self::FIXTURES.'/ReadsAndParses.php',
            self::FIXTURES.'/AsksAValidator.php',
        ]);

        $this->assertSame([
            self::FIXTURES.'/ReadsAndParses.php' => ["16\tfile_get_contents()", "17\tnew ParserFactory"],
            self::FIXTURES.'/AsksAValidator.php' => [],
        ], $findings);
    }
}
