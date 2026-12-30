<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Replies;

use Domain\Core\Inboxes\Replies\ImportantTag;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ImportantTag::class)]
final class ImportantTagTest extends EngineTestCase
{
    #[TestWith(['![[important]] The text', 'The text'])]
    #[TestWith(["![[Important]]\nThe text", 'The text'])]
    #[TestWith(["First.\n![[Important]]\nThen.", "First.\nThen."])]
    public function test_a_line_that_opens_with_the_tag_calls_the_text_important(string $text, string $shown): void
    {
        $this->assertTrue(new ImportantTag()->isIn($text));
        $this->assertSame($shown, new ImportantTag()->without($text));
    }

    #[TestWith(['Important'])]
    #[TestWith(["```\n![[Important]]"])]
    #[TestWith(['Write `![[Important]]` above it'])]
    #[TestWith(["````\n```\n![[Important]]\n````"])]
    #[TestWith(["```\n![[Important]]\n```\nThat is how."])]
    public function test_an_example_of_the_tag_is_only_text(string $text): void
    {
        $this->assertFalse(new ImportantTag()->isIn($text));
        $this->assertSame($text, new ImportantTag()->without($text));
    }

    public function test_the_tag_with_nothing_beside_it_calls_nothing_important(): void
    {
        $this->assertTrue(new ImportantTag()->isAlone("![[Important]]\n"));
        $this->assertFalse(new ImportantTag()->isIn("![[Important]]\n"));
    }

    public function test_the_tag_a_text_ends_with_can_be_taken_off_outside_a_block_of_code(): void
    {
        $tag = new ImportantTag();

        $this->assertSame("Done.\n", $tag->beforeClosing("Done.\n![[Important]]\n")->get());
        $this->assertTrue($tag->beforeClosing("![[Important]]\nDone.")->isEmpty());
        $this->assertTrue($tag->beforeClosing("```\n![[Important]]\n")->isEmpty());
    }
}
