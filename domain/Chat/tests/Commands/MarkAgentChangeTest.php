<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Data\PageComponentData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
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

    public function test_a_saved_agent_change_restores_its_mark_and_action_values(): void
    {
        $inbox = $this->openInbox('Talk', [$this->actor()]);
        $component = new PageComponentData(new None(), 'dialogs/SwitchAccount.vue');
        $dialog = new DialogReferenceData('switch-account', component: new Some($component));
        $action = PageActionData::dialog('Switch account', $dialog)->adding('accounts', 'Work');
        $driverMark = DriverMarkData::inTextColour('Driver', '/drivers/mark.svg');
        $change = new AgentChangeData(
            'Account changed',
            AgentChangeState::Ready,
            new Some($driverMark),
            action: new Some($action),
        );
        $command = new MarkAgentChangeCommand($inbox->id, $change);

        $this->dispatch($command);

        $saved = ChatMark::query()->inInbox($inbox->id)->sole()->agent_change->get();
        $savedAction = $saved->action->get();
        $savedMark = $saved->mark->get();
        $savedItem = $savedAction->adds->get();
        $savedComponent = $savedAction->dialog->get()->component->get();

        $this->assertSame($driverMark->toArray(), $savedMark->toArray());
        $this->assertSame($action->adds->get()->toArray(), $savedItem->toArray());
        $this->assertSame($component->toArray(), $savedComponent->toArray());
    }
}
