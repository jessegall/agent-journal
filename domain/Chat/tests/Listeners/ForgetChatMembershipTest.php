<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use Domain\Chat\Broadcasts\ChatAgentWordsWritten;
use Domain\Chat\Listeners\ForgetChatMembership;
use Domain\Chat\Support\AgentTextFeed;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ForgetChatMembership::class)]
final class ForgetChatMembershipTest extends EngineTestCase
{
    use SeedsInbox;

    private Actor $owner;

    private Actor $guest;

    private string $chatId;

    private RunOrigin $origin;

    private int $position = 0;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->actor();
        $this->guest = $this->newActor();

        $agent = $this->newActor();

        $this->chatId = $this->openInbox('Talk', [$this->owner, $agent])->id;
        $this->origin = new RunOrigin('run', $agent->actorId(), InboxSubject::of($this->chatId));
    }

    public function test_who_joins_halfway_a_text_gets_the_rest_and_who_leaves_gets_nothing_more(): void
    {
        $this->assertSame([$this->owner->actorId()], $this->receiversOfNextWords());

        $this->domain(InboxesApi::class)->addMember($this->chatId, $this->guest->actorId());

        $this->assertEqualsCanonicalizing(
            [$this->owner->actorId(), $this->guest->actorId()],
            $this->receiversOfNextWords(),
        );

        $this->domain(InboxesApi::class)->removeMember($this->chatId, $this->guest->actorId());

        $this->assertSame([$this->owner->actorId()], $this->receiversOfNextWords());
    }

    public function test_the_words_of_an_agent_in_a_deleted_chat_reach_nobody(): void
    {
        $this->receiversOfNextWords();

        $this->dispatch(new DeleteInboxCommand($this->chatId));

        $this->assertSame([], $this->receiversOfNextWords());
    }

    /**
     * Has the agent write a few more words, and gives the ids of the users they were sent to.
     *
     * @return list<string>
     */
    private function receiversOfNextWords(): array
    {
        Event::fake([ChatAgentWordsWritten::class]);

        $piece = new TurnTextPiece(DriverTextType::Thinking, 1, ++$this->position, 'I read it. ', now()->toImmutable());

        $this->app->make(AgentTextFeed::class)->receive($this->origin, $piece);

        return Event::dispatched(ChatAgentWordsWritten::class)->sole()[0]->userIds;
    }
}
