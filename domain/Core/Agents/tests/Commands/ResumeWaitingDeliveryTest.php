<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Options\Option;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Commands\ResumeWaitingDelivery\ResumeWaitingDeliveryCommand;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Events\TurnDeliveryResumed;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ResumeWaitingDeliveryCommand::class)]
final class ResumeWaitingDeliveryTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_who_may_write_in_the_chat_resumes_what_waits_there_and_nobody_else(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $writer = $this->actor();
        $agentActorId = $this->agentActor()->actorId();
        $chatId = $this->openInbox('Deliveries', $writer)->id;

        $observation = new DeliveryObservation('inbox:inbox-1:message-1', [
            'message-1',
        ], TurnDeliveryStatus::Waiting, Option::fromValue('The folder is not ready.'));

        $this->dispatch(new RecordTurnDeliveryCommand($agentActorId, $chatId, $observation));

        $this->recordEvents();

        $command = new ResumeWaitingDeliveryCommand($agentActorId, $chatId);

        $this->current()->actAs($this->newActor());
        $this->assertThrows(fn () => $this->dispatch($command), AgentRefused::class);
        $this->assertRaisedTimes(TurnDeliveryResumed::class, 0);

        $this->current()->actAs($writer);
        $this->assertTrue($this->dispatch($command));
        $this->assertRaisedTimes(TurnDeliveryResumed::class, 1);

        Queue::assertPushed(ReplyToMessage::class, 1);
    }

    public function test_it_says_so_when_nothing_waits(): void
    {
        $chatId = $this->openInbox('Deliveries', $this->actor())->id;

        $this->assertFalse(
            $this->dispatch(new ResumeWaitingDeliveryCommand($this->agentActor()->actorId(), $chatId)),
        );
    }
}
