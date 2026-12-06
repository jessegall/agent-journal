<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ValueRuleScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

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
            ValueRuleScan::in([base_path('tests/Fixtures/ValueRules')]),
        );
    }

    public function test_no_value_of_the_project_declares_a_rules_method(): void
    {
        $this->assertNoResults(ValueRuleScan::in([app_path(), ...DomainFileReader::domainCode()]));
    }
}
