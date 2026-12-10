<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\IdPropertyRuleValidator;
use Tests\Fixtures\IdProperties\IdWithoutRule;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every id a Data, Dto or Resource holds as text carries #[Ulid] or #[Uuid], so a value that is no such id is caught
 * at its input and a text that is no id is named for what it is.
 */
#[TimeLimit(seconds: 20, reason: 'It reads the parsed value classes of the project.')]
final class IdPropertiesTest extends TestCase
{
    public function test_an_id_without_its_rule_is_listed_and_a_ruled_one_passes(): void
    {
        $facts = self::validatorFindings(IdPropertyRuleValidator::class, ['tests/Fixtures/IdProperties']);
        $missing = array_merge([], ...array_column(array_merge([], ...array_values($facts)), 'missing'));
        sort($missing);

        $this->assertSame([IdWithoutRule::class.'::agentId', IdWithoutRule::class.'::id'], $missing);
    }

    public function test_every_id_of_the_project_carries_its_rule(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(IdPropertyRuleValidator::class));
    }
}
