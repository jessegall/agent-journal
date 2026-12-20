<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Replies;

use App\Engine\Options\Option;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Dto\TaggedReplyBody;
use Domain\Core\Inboxes\Replies\TaggedReply;

#[Tests(TaggedReply::class)]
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
        $words = $this->read('![reply:inbox='.self::INBOX.',message=7] '.self::BODY)->get();

        $this->assertSame(strtolower(self::INBOX), $words->inboxId);
        $this->assertSame(7, $words->messageNumber);
        $this->assertSame(self::BODY, $words->body);
    }

    public function test_the_two_values_may_stand_in_either_order_and_a_line_break_may_follow(): void
    {
        $words = $this->read('![reply:message=12,inbox='.self::INBOX."]\n".self::BODY)->get();

        $this->assertSame(12, $words->messageNumber);
        $this->assertSame(self::BODY, $words->body);
    }

    public function test_a_value_with_percent_escapes_is_decoded_once(): void
    {
        $escaped = str_replace('0', '%30', self::INBOX);

        $words = $this->read("![reply:inbox={$escaped},message=3] ".self::BODY)->get();

        $this->assertSame(strtolower(self::INBOX), $words->inboxId);
    }

    public function test_an_inbox_is_named_in_small_or_in_capital_letters(): void
    {
        $inboxId = strtolower(self::INBOX);

        foreach ([$inboxId, self::INBOX] as $inbox) {
            $words = $this->read("![reply:inbox={$inbox},message=3] ".self::BODY)->get();

            $this->assertSame($inboxId, $words->inboxId);
        }
    }

    public function test_words_outside_the_exact_grammar_stay_ordinary_words(): void
    {
        $inbox = self::INBOX;

        $refused = [
            "[reply:inbox={$inbox},message=3] Done.",
            " ![reply:inbox={$inbox},message=3] Done.",
            "Done. ![reply:inbox={$inbox},message=3] Done.",
            '![reply:inbox=garden,message=3] Done.',
            "![reply:inbox={$inbox},message=03] Done.",
            "![reply:inbox={$inbox},message=0] Done.",
            "![reply:inbox={$inbox},message=3,extra=1] Done.",
            "![reply:inbox={$inbox},inbox={$inbox}] Done.",
            "![reply:inbox={$inbox}] Done.",
            "![reply:inbox={$inbox},message=3]Done.",
            "![reply:inbox={$inbox},message=3]  ",
            "![reply:inbox={$inbox},message=%G1] Done.",
            "![reply:inbox={$inbox},message=3 Done.",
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

    public function test_words_are_split_at_each_command_that_opens_a_line_and_a_command_inside_a_line_stays_words(): void
    {
        $first = '![reply:inbox='.self::INBOX.',message=3] First answer.'."\n";
        $inline = 'See ![reply:inbox='.self::INBOX.',message=4] here.'."\n";
        $second = '![reply:inbox='.self::INBOX.',message=5] Second answer.';

        $text = new TaggedReply()->textOf('Before.'."\n".$first.$inline.$second);

        $this->assertSame('Before.'."\n", $text->lead);

        $actual = array_column(array_map(fn (TaggedReplyBody $reply) => (array) $reply, $text->replies), 'messageNumber');

        $this->assertSame([
            3,
            5,
        ], $actual);

        $this->assertSame('First answer.'."\n".$inline, $text->replies[0]->body);
    }
}
