<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Agents;

use App\Agents\Dtos\TaggedReply;
use Tests\Deprecated\TestCase;

/**
 * A final reply command is recognised only at byte zero in its exact grammar: its two parameters in either order,
 * escapes decoded once, the body delivered unchanged after one delimiter; anything else is ordinary words.
 */
final class TaggedReplyTest extends TestCase
{
    private const string INBOX = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

    /**
     * A body of two lines whose second keeps its leading spaces.
     */
    private const string BODY = "Checked.\n  Two lines.";

    public function test_a_reply_names_its_inbox_and_message_in_either_order_and_keeps_its_body_bytes(): void
    {
        $first = TaggedReply::readFrom('![reply:inbox='.self::INBOX.',message=123] '.self::BODY);
        $reversed = TaggedReply::readFrom('![reply:message=123,inbox='.self::INBOX."]\nChecked.");

        $inboxId = strtolower(self::INBOX);
        $firstRead = [$first->inboxId, $first->messageNumber, $first->body];
        $reversedRead = [$reversed->inboxId, $reversed->messageNumber, $reversed->body];

        $this->assertSame([$inboxId, 123, self::BODY], $firstRead);
        $this->assertSame([$inboxId, 123, 'Checked.'], $reversedRead);
    }

    public function test_words_outside_the_exact_grammar_are_no_reply(): void
    {
        $inbox = self::INBOX;
        $refused = [
            "[reply:inbox={$inbox},message=1] Without the bang.",
            " ![reply:inbox={$inbox},message=1] Not at byte zero.",
            "![reply:inbox={$inbox},message=1]No delimiter.",
            "![reply:inbox={$inbox},message=1]   ",
            "![reply:inbox={$inbox},message=01] Leading zero.",
            "![reply:inbox={$inbox},inbox={$inbox},message=1] Repeated.",
            "![reply:inbox={$inbox}] Missing message.",
            "![reply:inbox={$inbox},message=1,extra=x] Extra.",
            '![reply:inbox='.strtolower($inbox).',message=1] Lowercase inbox.',
            "![reply:inbox={$inbox},message=1%2] Bad escape.",
            "![send:inbox={$inbox},message=1] Unknown action.",
            "![reply:inbox = {$inbox},message=1] Spaces.",
        ];

        $recognised = array_filter($refused, TaggedReply::isWrittenIn(...));

        $this->assertSame([], $recognised);
    }

    public function test_an_escaped_value_is_decoded_once(): void
    {
        $escaped = '![reply:message=1,inbox=01ARZ3NDEKTSV4RRFFQ69G5F%41V] Done.';

        $this->assertSame(strtolower(self::INBOX), TaggedReply::readFrom($escaped)->inboxId);
    }
}
