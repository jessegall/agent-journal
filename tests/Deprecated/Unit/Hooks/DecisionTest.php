<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Hooks;

use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\States\Decisions\Exceptions\NoRefusalReason;
use App\Deprecated\States\Decisions\Exceptions\NoReplacementLine;
use App\Deprecated\States\Decisions\Refused;
use App\Deprecated\States\Decisions\StateReplyDecision;
use Tests\Deprecated\Support\TestText;
use Tests\Deprecated\TestCase;

final class DecisionTest extends TestCase
{
    private const string REASON = 'Save the test run first.';

    public function test_each_named_constructor_gives_its_reply(): void
    {
        $this->assertSame(ReplyType::Allow, StateReplyDecision::allow()->replyType());
        $this->assertSame(ReplyType::Delegate, StateReplyDecision::delegate()->replyType());
        $this->assertSame(ReplyType::Deny, StateReplyDecision::deny(TestText::of(self::REASON))->replyType());
        $this->assertSame(ReplyType::Rewrite, StateReplyDecision::rewrite('npm test')->replyType());
    }

    public function test_a_denial_carries_its_reason(): void
    {
        $reason = TestText::of(self::REASON);
        $refused = StateReplyDecision::deny($reason)->reply;

        $this->assertInstanceOf(Refused::class, $refused);
        $this->assertSame($reason, $refused->reason()->text);
    }

    public function test_a_registered_text_key_becomes_the_denial_reason(): void
    {
        $decision = StateReplyDecision::deny('core.messages.closing_words_offer');

        $this->assertSame('core.messages.closing_words_offer', $decision->refusalReason()->key);
        $this->assertSame([], $decision->refusalReason()->values);
    }

    public function test_a_rewrite_has_no_refusal_reason(): void
    {
        $this->expectException(NoRefusalReason::class);

        StateReplyDecision::rewrite('ls')->refusalReason();
    }

    public function test_a_denial_has_no_replacement_line(): void
    {
        $this->expectException(NoReplacementLine::class);

        StateReplyDecision::deny(TestText::of(self::REASON))->replacementLine();
    }
}
