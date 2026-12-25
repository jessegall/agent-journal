<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use Tests\Support\TimeLimits\TimeLimit;
use Tools\PHPStan\KeyedCallableRule;

/**
 * A function of PHP that would get the key of a collection as an argument is reported by PHPStan, and no other.
 */
#[TimeLimit(seconds: 120, reason: 'It runs PHPStan on one fixture.')]
final class KeyedCallableRuleTest extends PhpStanRuleTestCase
{
    public function test_only_a_function_that_gets_the_key_of_a_collection_is_reported(): void
    {
        // PHPStan names one of the two itself as well, as it knows its keys.
        $messages = $this->messagesOf(KeyedCallableRule::class, 'journal.keyedCallable', 'KeyedCallables');

        $this->assertSame([
            'mb_strtolower(...) gets the key of the collection as its second argument.',
            'is_numeric(...) gets the key of the collection as its second argument.',
        ], $messages);
    }
}
