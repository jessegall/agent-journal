<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Replies;

use App\Engine\Options\Option;
use Domain\Core\Inboxes\Dto\TaggedReplyBody;
use Domain\Core\Inboxes\Replies\TaggedReply;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaggedReply::class)]
final class TaggedReplyTest extends EngineTestCase
{
    /**
     * An inbox id as the presented line writes it.
     */
    private const string INBOX = '01JQ5Z0000000000000000000A';

    /**
     * An answer with spaces and line breaks that must arrive as it was written.
     */
    private const string BODY = "Done.\n\n  Two spaces stay. ";

    public function test_the_command_gives_the_message_it_names_and_the_answer_byte_for_byte(): void
    {
        $words = $this->read('![reply:inbox='.self::INBOX.',message=01JAAAAAAAAAAAAAAAAAAAAAA7] '.self::BODY)->get();

        $this->assertSame(strtolower(self::INBOX), $words->inboxId);
        $this->assertSame('01jaaaaaaaaaaaaaaaaaaaaaa7', $words->messageId->get());
        $this->assertSame(self::BODY, $words->body);
    }

    public function test_the_two_values_may_stand_in_either_order_and_a_line_break_may_follow(): void
    {
        $words = $this->read('![reply:message=01JAAAAAAAAAAAAAAAAAAAAA12,inbox='.self::INBOX."]\n".self::BODY)->get();

        $this->assertSame('01jaaaaaaaaaaaaaaaaaaaaa12', $words->messageId->get());
        $this->assertSame(self::BODY, $words->body);
    }

    public function test_an_answer_directly_after_the_command_is_read_too(): void
    {
        $words = $this->read('![reply:inbox='.self::INBOX.',message=01JAAAAAAAAAAAAAAAAAAAAAA7]'.self::BODY)->get();

        $this->assertSame('01jaaaaaaaaaaaaaaaaaaaaaa7', $words->messageId->get());
        $this->assertSame(self::BODY, $words->body);
    }

    public function test_an_answer_to_the_same_message_joins_the_words_outside_the_blocks(): void
    {
        $messageId = '01jaaaaaaaaaaaaaaaaaaaaaa7';
        $command = '![reply:inbox='.self::INBOX.",message={$messageId}]";

        $text = new TaggedReply()->textOf("Read.\n{$command} Done.")->inOneReplyTo($messageId);

        $this->assertSame([], $text->replies);
        $this->assertSame('Read.Done.', str_replace("\n", '', $text->lead));
        $this->assertTrue($text->after->isEmpty());
    }

    public function test_a_tag_above_the_command_calls_the_answer_below_it_important(): void
    {
        $command = '![reply:inbox='.self::INBOX.',message=01JAAAAAAAAAAAAAAAAAAAAAA7]';

        $text = new TaggedReply()->textOf("![[Important]]\n{$command} Done.");

        $this->assertSame([], array_filter([$text->lead]));
        $this->assertSame("![[Important]]\nDone.", $text->replies[0]->body);
    }

    public function test_a_tag_between_two_blocks_calls_the_second_one_important(): void
    {
        $inbox = self::INBOX;
        $first = "![reply:inbox={$inbox},message=01JAAAAAAAAAAAAAAAAAAAAAA7]";
        $second = "![reply:inbox={$inbox},message=01JAAAAAAAAAAAAAAAAAAAAAA8]";

        foreach (["\n![end]\n", "\n"] as $between) {
            $text = new TaggedReply()->textOf("{$first}\nOne.{$between}![[Important]]\n{$second}\nTwo.");

            $this->assertSame('One.', trim($text->replies[0]->body));
            $this->assertSame("![[Important]]\nTwo.", $text->replies[1]->body);
            $this->assertSame('', trim($text->lead.$text->after->getOrElse('')));
        }
    }

    public function test_the_words_after_a_command_that_names_no_message_come_without_it(): void
    {
        $inbox = self::INBOX;

        $text = new TaggedReply()->textOf("Before.\n![reply:inbox={$inbox},message=0]Done.\n![reply:INBOX] And more.");

        $this->assertSame([], $text->replies);
        $this->assertSame("Before.\nDone.\nAnd more.", $text->lead);
    }

    public function test_a_command_alone_on_its_line_stays_as_an_agent_shows_how_to_write_one(): void
    {
        $words = "```\n![reply:inbox=INBOX_ID,message=MESSAGE_ID]\n```";

        $this->assertTrue(new TaggedReply()->textOf($words)->isOnly($words));
    }

    public function test_a_value_with_percent_escapes_is_decoded_once(): void
    {
        $escaped = str_replace('0', '%30', self::INBOX);

        $words = $this->read("![reply:inbox={$escaped},message=01JAAAAAAAAAAAAAAAAAAAAAA3] ".self::BODY)->get();

        $this->assertSame(strtolower(self::INBOX), $words->inboxId);
    }

    public function test_an_inbox_is_named_in_small_or_in_capital_letters(): void
    {
        $inboxId = strtolower(self::INBOX);

        foreach ([$inboxId, self::INBOX] as $inbox) {
            $words = $this->read("![reply:inbox={$inbox},message=01JAAAAAAAAAAAAAAAAAAAAAA3] ".self::BODY)->get();

            $this->assertSame($inboxId, $words->inboxId);
        }
    }

    public function test_words_outside_the_exact_grammar_stay_ordinary_words(): void
    {
        $inbox = self::INBOX;

        $refused = [
            "[reply:inbox={$inbox},message=01JAAAAAAAAAAAAAAAAAAAAAA3] Done.",
            " ![reply:inbox={$inbox},message=01JAAAAAAAAAAAAAAAAAAAAAA3] Done.",
            "Done. ![reply:inbox={$inbox},message=01JAAAAAAAAAAAAAAAAAAAAAA3] Done.",
            '![reply:inbox=garden,message=01JAAAAAAAAAAAAAAAAAAAAAA3] Done.',
            "![reply:inbox={$inbox},message=0] Done.",
            "![reply:inbox={$inbox},message=01JAAAAAAAAAAAAAAAAAAAAAA3,extra=1] Done.",
            "![reply:inbox={$inbox},inbox={$inbox}] Done.",
            "![reply:inbox={$inbox},message=01JAAAAAAAAAAAAAAAAAAAAAA3]  ",
            "![reply:inbox={$inbox},message=%G1] Done.",
            "![reply:inbox={$inbox},message=01JAAAAAAAAAAAAAAAAAAAAAA3 Done.",
        ];

        foreach ($refused as $words) {
            $this->assertTrue($this->read($words)->isEmpty(), $words);
        }
    }

    /**
     * What the reader makes of the words.
     *
     * @param  string  $words
     * @return Option<TaggedReplyBody>
     */
    private function read(string $words): Option
    {
        return $this->app->make(TaggedReply::class)->read($words);
    }

    public function test_two_commands_for_one_message_are_one_answer_with_both_texts(): void
    {
        $toFirst = '![reply:inbox='.self::INBOX.',message=01JAAAAAAAAAAAAAAAAAAAAAA3] ';
        $toSecond = '![reply:inbox='.self::INBOX.',message=01JAAAAAAAAAAAAAAAAAAAAAA5] ';

        $words = "{$toFirst}The start.\n\n{$toSecond}Something else.\n{$toFirst}The rest.";
        $replies = new TaggedReply()->textOf($words)->replies;

        $this->assertSame(["The start.\n\nThe rest.", "Something else.\n"], array_column($replies, 'body'));
    }

    public function test_words_are_split_at_each_command_that_opens_a_line_and_a_command_inside_a_line_stays_words(): void
    {
        $first = '![reply:inbox='.self::INBOX.',message=01JAAAAAAAAAAAAAAAAAAAAAA3] First answer.'."\n";
        $inline = 'See ![reply:inbox='.self::INBOX.',message=01JAAAAAAAAAAAAAAAAAAAAAA4] here.'."\n";
        $second = '![reply:inbox='.self::INBOX.',message=01JAAAAAAAAAAAAAAAAAAAAAA5] Second answer.';

        $text = new TaggedReply()->textOf('Before.'."\n".$first.$inline.$second);

        $this->assertSame('Before.'."\n", $text->lead);

        $actual = array_map(static fn (TaggedReplyBody $reply): string => $reply->messageId->get(), $text->replies);

        $this->assertSame(['01jaaaaaaaaaaaaaaaaaaaaaa3', '01jaaaaaaaaaaaaaaaaaaaaaa5'], $actual);

        $this->assertSame('First answer.'."\n".$inline, $text->replies[0]->body);
    }

    public function test_a_line_ends_the_block_and_what_follows_is_ordinary_words_again(): void
    {
        $first = '![reply:inbox='.self::INBOX.',message=01JAAAAAAAAAAAAAAAAAAAAAA3]';
        $second = '![reply:inbox='.self::INBOX.',message=01JAAAAAAAAAAAAAAAAAAAAAA5]';

        $words = "Before.\n{$first}\nFor the first.\n![end]\nBetween.\n{$second} For the second.\n![end]\nAfter.";
        $text = new TaggedReply()->textOf($words);

        $this->assertSame("Before.\n", $text->lead);
        $this->assertSame("Between.\nAfter.", $text->after->get());
        $this->assertSame(['For the first.', 'For the second.'], array_column($text->replies, 'body'));
    }

    public function test_a_command_without_a_message_names_the_inbox_alone(): void
    {
        $words = $this->read('![reply:inbox='.self::INBOX.'] Done.')->get();

        $this->assertTrue($words->messageId->isEmpty());
        $this->assertSame('Done.', $words->body);
    }

    public function test_an_end_without_a_command_and_a_command_or_end_in_code_are_ordinary_words(): void
    {
        $command = '![reply:inbox='.self::INBOX.',message=01JAAAAAAAAAAAAAAAAAAAAAA3]';
        $plain = "Look.\n![end]\n```\n{$command} Not sent.\n```\n";

        $this->assertTrue(new TaggedReply()->textOf($plain)->isOnly($plain));

        $text = new TaggedReply()->textOf("{$command} Sent.\n~~~\n![end]\n~~~");

        $this->assertSame("Sent.\n~~~\n![end]\n~~~", $text->replies[0]->body);
    }
}
