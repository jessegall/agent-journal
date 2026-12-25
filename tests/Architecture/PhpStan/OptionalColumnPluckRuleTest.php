<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use Tests\Support\TimeLimits\TimeLimit;
use Tools\PHPStan\OptionalColumnPluckRule;

/**
 * A query of a model that plucks an optional column is reported by PHPStan, and no other pluck.
 */
#[TimeLimit(seconds: 120, reason: 'It runs PHPStan on one fixture.')]
final class OptionalColumnPluckRuleTest extends PhpStanRuleTestCase
{
    public function test_only_an_optional_column_that_is_read_through_its_model_is_reported(): void
    {
        $messages = $this->messagesOf(
            OptionalColumnPluckRule::class,
            'journal.optionalColumnPluck',
            'OptionalColumnPlucks',
        );

        $this->assertSame([
            'project_id is an optional column, so each value comes as an Option.',
            'project_id is an optional column, so each value comes as an Option.',
        ], $messages);
    }
}
