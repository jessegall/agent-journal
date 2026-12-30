<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use App\Http\Data\TextBlockData;
use Carbon\CarbonImmutable;
use Domain\Chat\Broadcasts\ChatAgentWordsWritten;
use Domain\Chat\Data\ChatAgentTextData;
use Domain\Chat\Data\ChatWrittenReplyData;
use Domain\Chat\Support\AgentTextFeed;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentTextFeed::class)]
final class AgentTextFeedTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;

    /**
     * When the texts began: each a second after the one before it.
     */
    private const string FIRST_BEGAN = '2026-12-28T10:00:00.250000Z';

    public function test_the_words_reach_the_members_of_the_chat_but_not_the_agent_or_anyone_else(): void
    {
        $owner = $this->actor();
        $agent = $this->newActor();

        $this->newActor();

        $chat = $this->openInbox('Talk', [$owner, $agent]);

        Event::fake([ChatAgentWordsWritten::class]);

        $origin = new RunOrigin('run', $agent->actorId(), InboxSubject::of($chat->id));

        $this->feed()->receive($origin, self::thought(1, 1, 'I read it.'));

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
                $this->feed()->receive($origin, self::thought(1, $position, 'I read it. '));
            }
        });

        $this->assertCount(1, $queries);
    }

    public function test_a_page_that_opens_halfway_gets_the_text_so_far_and_a_new_text_takes_its_place(): void
    {
        $origin = $this->chatOrigin();
        $feed = $this->feed();

        $feed->receive($origin, self::thought(1, 1, "**Reading**\n\nI read"));
        $feed->receive($origin, self::thought(1, 2, ' it. The test'));

        $thought = $feed->textOf($origin)->get();

        $this->assertSame('I read it.', $thought->thought->get());
        $this->assertSame(2, $thought->position);

        $feed->receive($origin, self::reply(2, 1, 'Found'));

        $reply = $feed->textOf($origin)->get();

        $this->assertTrue($reply->thought->isEmpty());
        $this->assertSame([['<p>Found</p>']], self::htmlOf($reply));
    }

    public function test_a_word_that_only_says_there_is_nothing_to_add_never_shows(): void
    {
        $origin = $this->chatOrigin();
        $feed = $this->feed();

        $feed->receive($origin, self::reply(1, 1, 'I read it.'));
        $feed->receive($origin, self::reply(2, 1, 'Done'));
        $feed->receive($origin, self::reply(2, 2, '.'));

        $this->assertSame([['<p>I read it.</p>']], self::htmlOf($feed->textOf($origin)->get()));

        $feed->receive($origin, self::reply(3, 1, 'Done'));
        $feed->receive($origin, self::reply(3, 2, ' with the first half.'));

        $shown = self::htmlOf($feed->textOf($origin)->get());

        $this->assertSame([['<p>I read it.</p>'], ['<p>Done with the first half.</p>']], $shown);
    }

    public function test_each_text_stands_where_it_began_however_long_it_grows(): void
    {
        $origin = $this->chatOrigin();
        $feed = $this->feed();

        $feed->receive($origin, self::reply(1, 1, 'First'));
        $feed->receive($origin, self::thought(2, 1, 'One more thing.'));

        $thinking = $feed->textOf($origin)->get();

        $this->assertSame('One more thing.', $thinking->thought->get());
        $this->assertSame([['<p>First</p>']], self::htmlOf($thinking));

        $feed->receive($origin, self::reply(3, 1, 'Second'));
        $feed->receive($origin, self::reply(3, 2, ' text'));

        $written = $feed->textOf($origin)->get();

        $this->assertSame([['<p>First</p>'], ['<p>Second text</p>']], self::htmlOf($written));
        $this->assertSame([self::placeOf(1), self::placeOf(3)], array_column($written->replies, 'position'));
    }

    public function test_a_text_that_stands_in_a_message_goes_and_the_one_begun_since_goes_on(): void
    {
        $origin = $this->chatOrigin();
        $feed = $this->feed();

        $feed->receive($origin, self::reply(1, 1, 'First'));
        $feed->receive($origin, self::reply(2, 1, 'Second'));

        $feed->forget($origin, new Some(self::beganAt(2)));

        Event::fake([ChatAgentWordsWritten::class]);

        $this->feed()->receive($origin, self::reply(2, 2, " text\n\nand more"));

        $sent = Event::dispatched(ChatAgentWordsWritten::class)->sole()[0]->words;

        $this->assertSame(3, $sent->position);
        $this->assertSame([self::placeOf(2)], array_column($sent->replies, 'position'));

        $this->assertSame(
            [['<p>Second text</p>', '<p>and more</p>']],
            self::htmlOf($feed->textOf($origin)->get()),
        );

        $feed->forget($origin);

        $this->assertTrue($feed->textOf($origin)->isEmpty());
    }

    public function test_words_no_message_will_hold_are_taken_back_from_every_page_that_shows_them(): void
    {
        $origin = $this->chatOrigin();
        $feed = $this->feed();

        $feed->receive($origin, self::reply(1, 1, 'As I said'));

        Event::fake([ChatAgentWordsWritten::class]);

        $this->feed()->withdraw($origin);

        Event::assertDispatched(ChatAgentWordsWritten::class, static fn (ChatAgentWordsWritten $written): bool => (
            $written->words->position === 2 && $written->words->isWhole && $written->words->replies === []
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
            $feed->receive($origin, self::reply(1, $index + 1, $words));
        }

        $written = Event::dispatched(ChatAgentWordsWritten::class)
            ->map(static fn (array $arguments): ChatWrittenReplyData => $arguments[0]->words->replies[0]);

        $this->assertSame([0, 0, 1], $written->pluck('from')->all());
        $this->assertSame([], $written[0]->blocks);
        $this->assertSame(["<p>Roses<br>\nred</p>", '<p>Violets</p>'], self::blocksOf($written[1]));
        $this->assertSame(['<p>Violets <strong>blue</strong></p>', ''], self::blocksOf($written[2]));
        $this->assertSame("run();\n", $written[2]->blocks[1]->code->get()->code);
    }

    public function test_the_tag_never_shows_also_while_it_is_half_written(): void
    {
        $origin = $this->chatOrigin();
        $feed = $this->feed();
        $html = [];

        Event::fake([ChatAgentWordsWritten::class]);

        foreach (['![[Imp', 'ortant]]', "\nThe disk is full. Important: no."] as $index => $words) {
            $feed->receive($origin, self::reply(1, $index + 1, $words));

            $html[] = self::htmlOf($feed->textOf($origin)->get())[0];
        }

        $this->assertSame([[], [], ['<p>The disk is full. Important: no.</p>']], $html);
    }

    /**
     * A run of an agent in a chat with the signed-in user.
     */
    private function chatOrigin(): RunOrigin
    {
        $agent = $this->newActor();
        $chat = $this->openInbox('Talk', [$this->actor(), $agent]);

        return new RunOrigin('run', $agent->actorId(), InboxSubject::of($chat->id));
    }

    /**
     * The next words of what the agent thinks.
     */
    private static function thought(int $number, int $position, string $words): TurnTextPiece
    {
        return new TurnTextPiece(DriverTextType::Thinking, $number, $position, $words, self::beganAt($number));
    }

    /**
     * The next words of what the agent replies.
     */
    private static function reply(int $number, int $position, string $words): TurnTextPiece
    {
        return new TurnTextPiece(DriverTextType::Reply, $number, $position, $words, self::beganAt($number));
    }

    /**
     * When the text with the number began.
     */
    private static function beganAt(int $number): CarbonImmutable
    {
        return CarbonImmutable::parse(self::FIRST_BEGAN)->addSeconds($number - 1);
    }

    /**
     * Where the text with the number stands in the chat.
     */
    private static function placeOf(int $number): string
    {
        return ChronologicalPosition::textOfMoment(self::beganAt($number));
    }

    /**
     * The HTML of each block of each text.
     *
     * @param  ChatAgentTextData  $text
     * @return list<list<string>>
     */
    private static function htmlOf(ChatAgentTextData $text): array
    {
        return array_map(self::blocksOf(...), $text->replies);
    }

    /**
     * The HTML of each block of the text; empty for a code block.
     *
     * @param  ChatWrittenReplyData  $reply
     * @return list<string>
     */
    private static function blocksOf(ChatWrittenReplyData $reply): array
    {
        return array_map(static fn (TextBlockData $block): string => trim($block->html->getOrElse('')), $reply->blocks);
    }

    /**
     * The feed as the engine makes it.
     */
    private function feed(): AgentTextFeed
    {
        return $this->app->make(AgentTextFeed::class);
    }
}
