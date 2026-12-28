<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeliverMessage::class)]
final class DeliverMessageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    private Actor $agent;

    private string $inboxId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $user = $this->actor();

        $this->agent = $this->agentActor();
        $this->inboxId = $this->openInbox('Talk', [$user, $this->agent])->id;

        Queue::fake([ReplyToMessage::class]);
    }

    public function test_an_agent_the_journal_runs_gets_one_turn_on_a_message(): void
    {
        $message = $this->domain(InboxesApi::class)->send($this->inboxId, 'Paint the fence.');

        Queue::assertPushedTimes(ReplyToMessage::class, 1);
        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $turn): bool => $turn->messageId === $message->id,
        );
    }

    public function test_an_agent_that_was_deleted_gets_no_turn(): void
    {
        $reply = new ReplyToMessage($this->agent->actorId(), $this->inboxId, 'a-message');

        $agent = Agent::query()->forActorId($this->agent->actorId())->sole();

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));
        $this->app->call([new DeliverMessage($reply), 'handle']);

        Queue::assertNotPushed(ReplyToMessage::class);
    }
}
