<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\Models\ActorFrame;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\ReplyToMessageState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\Reaction;
use Illuminate\Support\Facades\Queue;
use Override;

#[StateTest(ReplyToMessageState::class)]
final class ReplyToMessageStateTest extends EngineTestCase
{
    use SeedsAccounts;

    private Actor $agent;

    private string $inboxId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class]);

        $this->agent = $this->agentActor();

        $this->inboxId = $this->inboxes()->create(label: 'Talk', members: [$this->actor(), $this->agent])->id;
    }

    public function test_each_message_a_user_writes_is_an_answer_the_agent_owes(): void
    {
        $this->write();
        $this->write();

        $this->assertSame(2, $this->owedCountOf($this->agent));
    }

    public function test_each_agent_in_the_inbox_owes_its_own_answer(): void
    {
        $second = $this->agentActor();

        $this->dispatch(new AddInboxMemberCommand($this->inboxId, $second->actorId()));

        $this->write();

        $this->assertSame([1, 1], [$this->owedCountOf($this->agent), $this->owedCountOf($second)]);
    }

    public function test_a_reaction_of_the_agent_ends_the_answer_it_owed(): void
    {
        $messageId = $this->write();

        $this->asActor(
            $this->agent,
            fn (): mixed => $this->inboxes()->addReaction($this->inboxId, $messageId, Reaction::ThumbsUp),
        );

        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_a_deleted_message_is_owed_no_answer(): void
    {
        $messageId = $this->write();

        $this->dispatch(new DeleteMessageCommand($this->inboxId, $messageId));

        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_an_agent_that_left_the_inbox_owes_no_answer_there(): void
    {
        $this->write();

        $this->dispatch(new RemoveInboxMemberCommand($this->inboxId, $this->agent->actorId()));

        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    /**
     * Writes a message as the signed-in user; gives back its id.
     */
    private function write(): string
    {
        return $this->inboxes()->send($this->inboxId, 'Which one?')->id;
    }

    /**
     * How many answers the agent owes.
     */
    private function owedCountOf(Actor $agent): int
    {
        return ActorFrame::query()->forActor($agent->actorId())->forTypes(['agents.reply_to_message'])->count();
    }

    /**
     * The inboxes domain.
     */
    private function inboxes(): InboxesApi
    {
        return $this->domain(InboxesApi::class);
    }
}
