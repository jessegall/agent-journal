<?php

declare(strict_types=1);

namespace Tests\Engine\Triggers;

use App\Engine\Triggers\Data\MessageShownConditionData;
use App\Engine\Triggers\Dto\MessageFacts;
use App\Engine\Triggers\Enums\MessageFeature;
use App\Engine\Triggers\Enums\MessageSender;
use App\Engine\Triggers\MessageShown;
use App\Engine\Triggers\SpokenWords;
use Illuminate\Support\Collection;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MessageShown::class)]
final class MessageShownTest extends EngineTestCase
{
    public function test_a_message_counts_with_its_sender_and_every_feature_asked(): void
    {
        $asked = new MessageShownConditionData(
            new Collection([MessageSender::Outside]),
            new Collection([MessageFeature::Reply, MessageFeature::HasFile]),
        );

        $with = static fn (MessageSender $sender, MessageFeature ...$has): MessageFacts => new MessageFacts(
            'a',
            SpokenWords::of('anything'),
            $sender,
            array_values($has),
        );

        $trigger = new MessageShown();
        $both = [MessageFeature::Reply, MessageFeature::HasFile];

        $this->assertTrue($trigger->matches($with(MessageSender::Outside, ...$both), $asked));
        $this->assertFalse($trigger->matches($with(MessageSender::Outside, MessageFeature::Reply), $asked));
        $this->assertFalse($trigger->matches($with(MessageSender::User, ...$both), $asked));
        $this->assertTrue($trigger->matches($with(MessageSender::Agent), new MessageShownConditionData()));
    }
}
