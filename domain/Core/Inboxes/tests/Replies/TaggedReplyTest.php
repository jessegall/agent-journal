<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Replies;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Dto\TaggedReplyWords;
use Domain\Core\Inboxes\Replies\TaggedReply;
use PhpOption\Option;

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

    public function test_words_outside_the_exact_grammar_stay_ordinary_words(): void
    {
        $inbox = self::INBOX;
        $lowercase = strtolower($inbox);

        $refused = [
            "[reply:inbox={$inbox},message=3] Done.",
            " ![reply:inbox={$inbox},message=3] Done.",
            "Done. ![reply:inbox={$inbox},message=3] Done.",
            "![reply:inbox={$lowercase},message=3] Done.",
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
     * @return Option<TaggedReplyWords>
     */
    private function read(string $words): Option
    {
        return $this->app->make(TaggedReply::class)->read($words);
    }
}
