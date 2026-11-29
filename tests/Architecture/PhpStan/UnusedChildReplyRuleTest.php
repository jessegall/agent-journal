<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tests\Fixtures\PhpStan\HandlerAnswerType\DrawCardCommand;
use Tests\Fixtures\PhpStan\HandlerAnswerType\UnusedDrawHandler;

/**
 * A handler that yields a child command and never uses its reply is reported; a used reply, a child declared with
 * then(), and a handler marked AtomicChildren pass.
 *
 * @extends RuleTestCase<UnusedChildReplyRule>
 */
final class UnusedChildReplyRuleTest extends RuleTestCase
{
    public function test_only_an_unused_reply_of_an_unmarked_handler_is_reported(): void
    {
        $this->analyse(glob(dirname(__DIR__, 2).'/Fixtures/PhpStan/HandlerAnswerType/*.php') ?: [], [
            [sprintf(UnusedChildReplyRule::MESSAGE, UnusedDrawHandler::class, DrawCardCommand::class), 14],
        ]);
    }

    protected function getRule(): Rule
    {
        return new UnusedChildReplyRule();
    }
}
