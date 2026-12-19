<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Broadcasts\ChatAgentWordsWritten;
use Domain\Chat\Support\AgentTextFeed;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Event;

#[Tests(AgentTextFeed::class)]
final class AgentTextFeedTest extends EngineTestCase
{
    public function test_the_words_reach_the_members_of_the_chat_but_not_the_agent_or_anyone_else(): void
    {
        $owner = $this->actor();
        $agent = $this->newActor();

        $this->newActor();

        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$owner, $agent]);

        Event::fake([ChatAgentWordsWritten::class]);

        $origin = new RunOrigin('run', $agent->actorId(), InboxSubject::of($chat->id));

        $this->feed()->receive($origin, new TurnTextPiece(DriverTextType::Thinking, 1, 1, 'I read it.'));

        Event::assertDispatched(ChatAgentWordsWritten::class, static fn (ChatAgentWordsWritten $written): bool => (
            $written->userIds === [$owner->actorId()]
                && $written->inboxId === $chat->id
                && $written->words->words === 'I read it.'
        ));
    }

    public function test_a_page_that_opens_halfway_gets_the_text_so_far_and_a_new_text_takes_its_place(): void
    {
        $agent = $this->newActor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor(), $agent]);
        $origin = new RunOrigin('run', $agent->actorId(), InboxSubject::of($chat->id));
        $feed = $this->feed();

        $feed->receive($origin, new TurnTextPiece(DriverTextType::Thinking, 1, 1, 'I read'));
        $feed->receive($origin, new TurnTextPiece(DriverTextType::Thinking, 1, 2, ' it.'));

        $thought = $feed->textOf($origin)->get();

        $this->assertSame('I read it.', $thought->words);
        $this->assertSame(2, $thought->position);

        $feed->receive($origin, new TurnTextPiece(DriverTextType::Reply, 2, 1, 'Done'));

        $reply = $feed->textOf($origin)->get();

        $this->assertSame(DriverTextType::Reply, $reply->type);
        $this->assertSame('Done', $reply->words);
    }

    /**
     * The feed as the engine makes it.
     */
    private function feed(): AgentTextFeed
    {
        return $this->app->make(AgentTextFeed::class);
    }
}
