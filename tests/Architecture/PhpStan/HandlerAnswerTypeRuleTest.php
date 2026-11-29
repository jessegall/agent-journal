<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use App\Bus\Answers\AfterCommit;
use App\Support\Decisions\Decision;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tests\Fixtures\PhpStan\HandlerAnswerType\AfterCommitResultHandler;
use Tests\Fixtures\PhpStan\HandlerAnswerType\CardDrawn;
use Tests\Fixtures\PhpStan\HandlerAnswerType\DecisionResultHandler;
use Tests\Fixtures\PhpStan\HandlerAnswerType\EventResultHandler;
use Tests\Fixtures\PhpStan\HandlerAnswerType\WrongTypeHandler;

/**
 * A returned, a yielded and a terminal command, a HandlerAnswer of the declared value and a yielded AfterCommit whose
 * reply is null all pass; a value of another type, and an AfterCommit, a decision or an event standing as the business
 * result, are reported.
 *
 * @extends RuleTestCase<HandlerAnswerTypeRule>
 */
final class HandlerAnswerTypeRuleTest extends RuleTestCase
{
    public function test_the_parity_shapes_pass_and_each_wrong_result_is_reported(): void
    {
        $this->analyse(glob(dirname(__DIR__, 2).'/Fixtures/PhpStan/HandlerAnswerType/*.php') ?: [], [
            [sprintf(HandlerAnswerTypeRule::MESSAGE, WrongTypeHandler::class.'::handle', 'int', 'string'), 13],
            [self::protocol(AfterCommitResultHandler::class, AfterCommit::class), 18],
            [self::protocol(DecisionResultHandler::class, Decision::class), 14],
            [self::protocol(EventResultHandler::class, CardDrawn::class), 13],
        ]);
    }

    /**
     * @return list<string>
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__.'/HandlerYieldType.neon'];
    }

    protected function getRule(): Rule
    {
        return new HandlerAnswerTypeRule();
    }

    private static function protocol(string $handler, string $part): string
    {
        return sprintf(HandlerAnswerTypeRule::PROTOCOL_MESSAGE, "{$handler}::handle", $part);
    }
}
