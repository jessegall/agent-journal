<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Contracts\DriverLauncher;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\TurnInInbox;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\TryTurnAgain;
use Domain\Core\Agents\Tests\Support\LosesWorkers;
use Domain\Core\Agents\Tests\Support\PlaysRecordedReplies;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TryTurnAgain::class)]
final class TryTurnAgainTest extends EngineTestCase
{
    use LosesWorkers;
    use PlaysRecordedReplies;
    use ResolvesMessages;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_turn_whose_worker_was_lost_before_the_prompt_is_answered_once(): void
    {
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $agent = $this->dispatch(new CreateAgentCommand($this->sharedAccountId(), $data));
        $inboxId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $queue = Queue::getFacadeRoot();

        Queue::fake([ReplyToMessage::class]);

        $this->domain(InboxesApi::class)->send($inboxId, self::QUESTION);

        Queue::swap($queue);

        $messageId = $this->messagesIn($inboxId)[0]->id;
        $prompt = self::presented($inboxId, $messageId, self::QUESTION);

        $this->instance(DriverLauncher::class, $this->driverShowing(self::RECORDING, self::QUESTION, $prompt));

        $turn = new TurnInInbox($agent->actorId(), $inboxId, $prompt, [$messageId]);

        $this->runLine($this->lineAfterLostWorker(new TryTurnAgain($turn)));

        $this->assertSame(['apple'], $this->bodiesWrittenBy($inboxId, $agent->actorId()));
        $this->assertDatabaseCount('driver_runs', 1);
    }
}
