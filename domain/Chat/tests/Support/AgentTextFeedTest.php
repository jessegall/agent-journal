<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use App\Http\Data\TextBlockData;
use Domain\Chat\Broadcasts\ChatAgentWordsWritten;
use Domain\Chat\Data\ChatAgentTextData;
use Domain\Chat\Support\AgentTextFeed;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\Tests;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[Tests(AgentTextFeed::class)]
final class AgentTextFeedTest extends EngineTestCase
{
    use CountsDatabaseQueries;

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
                && $written->words->thought->getOrElse(null) === 'I read it.'
        ));
    }

    public function test_the_members_of_the_chat_are_read_once_for_a_whole_text(): void
    {
        $origin = $this->chatOrigin();

        $queries = $this->queriesOn('inbox_members', function () use ($origin): void {
            foreach (range(1, 10) as $position) {
                $this->feed()->receive(
                    $origin,
                    new TurnTextPiece(DriverTextType::Thinking, 1, $position, 'I read it. '),
                );
            }
        });

        $this->assertCount(1, $queries);
    }

    public function test_a_page_that_opens_halfway_gets_the_text_so_far_and_a_new_text_takes_its_place(): void
    {
        $origin = $this->chatOrigin();
        $feed = $this->feed();

        $feed->receive($origin, new TurnTextPiece(DriverTextType::Thinking, 1, 1, "**Reading**\n\nI read"));
        $feed->receive($origin, new TurnTextPiece(DriverTextType::Thinking, 1, 2, ' it. The test'));

        $thought = $feed->textOf($origin)->get();

        $this->assertSame('I read it.', $thought->thought->get());
        $this->assertSame(2, $thought->position);

        $feed->receive($origin, new TurnTextPiece(DriverTextType::Reply, 2, 1, 'Done'));

        $reply = $feed->textOf($origin)->get();

        $this->assertTrue($reply->thought->isEmpty());
        $this->assertSame(['<p>Done</p>'], self::htmlOf($reply));
    }

    public function test_what_the_agent_wrote_stays_when_it_thinks_again_and_writes_on(): void
    {
        $origin = $this->chatOrigin();
        $feed = $this->feed();

        $feed->receive($origin, new TurnTextPiece(DriverTextType::Reply, 1, 1, 'First'));
        $feed->receive($origin, new TurnTextPiece(DriverTextType::Thinking, 2, 1, 'One more thing.'));

        $thinking = $feed->textOf($origin)->get();

        $this->assertSame('One more thing.', $thinking->thought->get());
        $this->assertSame(['<p>First</p>'], self::htmlOf($thinking));

        $feed->receive($origin, new TurnTextPiece(DriverTextType::Reply, 3, 1, 'Second'));

        $this->assertSame(['<p>First</p>', '<p>Second</p>'], self::htmlOf($feed->textOf($origin)->get()));
    }

    public function test_words_no_message_will_hold_are_taken_back_from_every_page_that_shows_them(): void
    {
        $origin = $this->chatOrigin();
        $feed = $this->feed();

        $feed->receive($origin, new TurnTextPiece(DriverTextType::Reply, 1, 1, 'As I said'));

        Event::fake([ChatAgentWordsWritten::class]);

        $this->feed()->withdraw($origin);

        Event::assertDispatched(ChatAgentWordsWritten::class, static fn (ChatAgentWordsWritten $written): bool => (
            $written->words->position === 2 && $written->words->from === 0 && $written->words->blocks === []
        ));

        $this->assertTrue($feed->textOf($origin)->isEmpty());
    }

    public function test_a_reply_is_sent_from_the_first_block_that_changed_as_its_message_will_be_drawn(): void
    {
        $origin = $this->chatOrigin();

        Event::fake([ChatAgentWordsWritten::class]);

        $feed = $this->feed();

        $pieces = ['![reply:inbox=01abc,mess', "age=2] Roses\nred\n\nViolets", " **blue**\n\n```\nrun();"];

        foreach ($pieces as $index => $words) {
            $feed->receive($origin, new TurnTextPiece(DriverTextType::Reply, 1, $index + 1, $words));
        }

        $written = Event::dispatched(ChatAgentWordsWritten::class)
            ->map(static fn (array $arguments): ChatAgentTextData => $arguments[0]->words);

        $this->assertSame([0, 0, 1], $written->pluck('from')->all());
        $this->assertSame([], $written[0]->blocks);
        $this->assertSame(["<p>Roses<br>\nred</p>", '<p>Violets</p>'], self::htmlOf($written[1]));
        $this->assertSame(['<p>Violets <strong>blue</strong></p>', ''], self::htmlOf($written[2]));
        $this->assertSame("run();\n", $written[2]->blocks[1]->code->get()->code);
    }

    /**
     * A run of an agent in a chat with the signed-in user.
     */
    private function chatOrigin(): RunOrigin
    {
        $agent = $this->newActor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor(), $agent]);

        return new RunOrigin('run', $agent->actorId(), InboxSubject::of($chat->id));
    }

    /**
     * The HTML of each block; empty for a code block.
     *
     * @param  ChatAgentTextData  $text
     * @return list<string>
     */
    private static function htmlOf(ChatAgentTextData $text): array
    {
        return array_map(static fn (TextBlockData $block): string => trim($block->html->getOrElse('')), $text->blocks);
    }

    /**
     * The feed as the engine makes it.
     */
    private function feed(): AgentTextFeed
    {
        return $this->app->make(AgentTextFeed::class);
    }
}
