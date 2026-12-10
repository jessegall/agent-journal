<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\WireTestsValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A test of what crosses the wire lives in tests/Wire, the suite composer test leaves out, and says so with
 * #[OverTheWire]; every test there says so too. No test file still calls a mock by its old name.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every test file.')]
final class WireTestsTest extends TestCase
{
    private const string HOW_TO_MOVE = 'Move a test over the wire into tests/Wire and mark every test there #[OverTheWire]:';

    private const string HOW_TO_NAME = 'Call a mock a mock, never by its old name:';

    public function test_every_test_over_the_wire_lives_in_tests_wire_and_every_test_there_says_so(): void
    {
        $this->assertNoResults(self::faultsOf(WireTestsValidator::PLACEMENT), self::HOW_TO_MOVE);
    }

    public function test_no_test_file_calls_a_mock_by_its_old_name(): void
    {
        $this->assertNoResults(self::faultsOf(WireTestsValidator::OLD_NAME_RULE), self::HOW_TO_NAME);
    }

    /**
     * The project's faults of one rule, as "path fault".
     *
     * @return list<string>
     */
    private static function faultsOf(string $rule): array
    {
        $faults = ArchitectureTester::findingsOf(WireTestsValidator::class);
        $ofRule = array_filter($faults, fn (string $fault) => str_starts_with($fault, "{$rule}\t"));

        return array_values(array_map(fn (string $fault) => substr($fault, strlen($rule) + 1), $ofRule));
    }
}
