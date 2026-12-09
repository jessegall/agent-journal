<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ValueConstructorScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A Data, Dto or Resource is built only by its own named constructors: a method outside the value class that builds
 * one from its parameters alone moves onto the value class.
 */
final class ValueConstructorsTest extends TestCase
{
    private const string ADVICE = 'Move it onto its value class as a named constructor, such as PlanProgress::ofTasks($progress); '
        .'php tools/refactoring/value-constructors.php lists them.';

    #[TimeLimit(seconds: 20, reason: 'It scans PHP source across app and every installed domain.')]
    public function test_no_class_builds_a_value_class_outside_it(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(ValueConstructorScan::class, $folders) as $path => $lines) {
            $relative = substr($path, strlen(base_path()) + 1);

            foreach ($lines as $line) {
                $faults[] = "{$relative}:{$line}";
            }
        }

        $this->assertNoResults($faults, self::ADVICE);
    }

    public function test_a_method_building_a_value_with_new_or_from_is_found_and_its_constructor_is_not(): void
    {
        $counter = base_path('tests/Fixtures/ValueConstructors/TallyCounter.php');
        $tally = base_path('tests/Fixtures/ValueConstructors/Data/Tally.php');
        $findings = ArchitectureTester::findingsByFile(ValueConstructorScan::class, [$counter, $tally]);
        $methods = array_map(static fn (string $finding) => explode(' ', $finding)[1], $findings[$counter]);

        $this->assertSame(['TallyCounter::built', 'TallyCounter::filled'], $methods);
        $this->assertSame([], $findings[$tally] ?? []);
    }
}
