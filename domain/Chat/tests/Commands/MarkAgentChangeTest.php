<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Chat\Commands\MarkAgentChange\MarkAgentChangeCommand;
use Domain\Chat\Data\AgentChangeData;
use Domain\Chat\Enums\AgentChangeState;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkAgentChangeCommand::class)]
final class MarkAgentChangeTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_change_stands_in_the_chat_right_before_the_message_it_came_with(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;
        $messageAt = CarbonImmutable::parse('2027-01-04 10:00:30');
        $change = new AgentChangeData('Opus to Sonnet', AgentChangeState::Ready);

        $this->dispatch(new MarkAgentChangeCommand($chatId, $change, new Some($messageAt)));

        $mark = ChatMark::query()->inInbox($chatId)->sole();

        $this->assertSame(ChatMarkType::AgentChange, $mark->type);
        $this->assertSame('Opus to Sonnet', $mark->agent_change->get()->text);
        $this->assertTrue($mark->created_at->equalTo($messageAt->subMicrosecond()));
    }
}
