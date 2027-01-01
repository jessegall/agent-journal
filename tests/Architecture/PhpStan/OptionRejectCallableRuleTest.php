<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use Tests\Support\TimeLimits\TimeLimit;
use Tools\PHPStan\OptionRejectCallableRule;

/**
 * Checks predicates passed as values to an Option.
 */
#[TimeLimit(seconds: 120, reason: 'It runs PHPStan on one fixture.')]
final class OptionRejectCallableRuleTest extends PhpStanRuleTestCase
{
    public function test_only_option_reject_with_a_callable_is_reported(): void
    {
        $messages = $this->messagesOf(OptionRejectCallableRule::class, 'journal.optionRejectCallable', 'OptionReject');

        $message = 'Option reject compares its argument. Use filterNot() for a predicate.';
        $this->assertSame([$message, $message], $messages);
    }
}
