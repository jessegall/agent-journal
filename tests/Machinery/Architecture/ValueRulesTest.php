<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ValueRulesValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A Data, Dto or Resource checks its fields with validation attributes; a rule no attribute says yet gets a new one.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the project.')]
final class ValueRulesTest extends TestCase
{
    public function test_a_value_class_with_a_rules_method_is_listed_and_another_class_is_not(): void
    {
        $this->assertSame(
            ['tests/Fixtures/ValueRules/RuledValue.php:16'],
            self::locationsIn([base_path('tests/Fixtures/ValueRules')]),
        );
    }

    public function test_no_value_of_the_project_declares_a_rules_method(): void
    {
        $found = self::locationsIn([app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($found, ArchitectureTester::messageOf(ValueRulesValidator::class));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function locationsIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(ValueRulesValidator::class, $folders) as $locations) {
            array_push($found, ...$locations);
        }

        sort($found);

        return $found;
    }
}
