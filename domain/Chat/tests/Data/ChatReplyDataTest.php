<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Data;

use Domain\Chat\Data\ChatReplyData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatReplyData::class)]
final class ChatReplyDataTest extends EngineTestCase
{
    public function test_the_line_shows_the_text_without_marks_and_with_a_tag_the_writer_typed(): void
    {
        $body = "**First** line with `code`\nand <b>tags</b> & \"quotes\"";

        $reply = ChatReplyData::ofMessage('01jbbbbbbbbbbbbbbbbbbbbbbb', 'Ada', $body, isByViewer: false);

        $this->assertSame('First line with code and <b>tags</b> & "quotes"', $reply->text);
    }
}
