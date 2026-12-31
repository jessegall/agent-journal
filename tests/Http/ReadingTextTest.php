<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Data\OutlineEntryData;
use App\Http\Data\Reading\ReadingBlockData;
use App\Http\Data\Reading\ReadingCodeData;
use App\Http\Support\ReadingText;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadingText::class)]
final class ReadingTextTest extends EngineTestCase
{
    public function test_the_title_is_left_out_and_the_paragraph_below_it_is_the_line_that_sums_it_up(): void
    {
        $text = self::read(<<<'MARKDOWN'
            # Checks

            A check runs `npm test`.

            It runs again.

            ## Write a check

            ### Of a project
            MARKDOWN);

        $this->assertSame('A check runs <code>npm test</code>.', $text->summary->get());
        $this->assertSame('<p>It runs again.</p>', $text->blocks[0]->html->get());

        $this->assertSame(['Write a check'], array_map(
            static fn (OutlineEntryData $entry): string => $entry->text,
            $text->outline,
        ));
    }

    public function test_a_text_without_a_title_keeps_all_its_words(): void
    {
        $text = self::read("- One\n- Two");

        $this->assertTrue($text->summary->isEmpty());
        $this->assertCount(1, $text->blocks);
    }

    public function test_codes_with_a_name_that_follow_each_other_are_one_example(): void
    {
        $text = self::read(<<<'MARKDOWN'
            - Before

            ```sh Node.js
            npm test
            ```

            ```sh PHP
            composer test
            ```

            ```json
            {}
            ```
            MARKDOWN);

        $this->assertSame([[], ['Node.js', 'PHP'], ['JSON']], array_map(self::labelsOf(...), $text->blocks));
        $this->assertSame('composer test', $text->blocks[1]->codes[1]->code);
        $this->assertSame('sh', $text->blocks[1]->codes[1]->language->get());
    }

    #[TestWith(['TIP'])]
    #[TestWith(['NOTE'])]
    #[TestWith(['WARNING'])]
    #[TestWith(['CAUTION'])]
    #[TestWith(['IMPORTANT'])]
    public function test_a_marked_quote_is_a_note_and_another_stays_a_quote(string $mark): void
    {
        $text = self::read(<<<MARKDOWN
            - Before

            > [!{$mark}]
            > A check gets 30 seconds.

            > Said by somebody.
            MARKDOWN);

        $this->assertSame('<p>A check gets 30 seconds.</p>', $text->blocks[1]->note->get());
        $this->assertStringContainsString('<blockquote>', $text->blocks[2]->html->get());
    }

    public function test_a_details_element_folds_what_stands_in_it(): void
    {
        $text = self::read(<<<'MARKDOWN'
            - Before

            <details>
            <summary>Without Composer</summary>

            Do this.

            ```sh
            run
            ```

            </details>

            After.
            MARKDOWN);

        $fold = $text->blocks[1]->fold->get();

        $this->assertCount(3, $text->blocks);
        $this->assertSame('Without Composer', $fold->label);
        $this->assertSame([[], ['Shell']], array_map(self::labelsOf(...), $fold->blocks));
    }

    public function test_every_link_is_led_and_one_that_leaves_the_journal_opens_apart(): void
    {
        $text = ReadingText::of(
            '- [Pages](pages.md) and [the code](code.php)',
            static fn (string $address): string => match ($address) {
                'pages.md' => '/help/pages',
                default => 'https://example.com/code.php',
            },
        );

        $html = $text->blocks[0]->html->get();

        $this->assertStringContainsString('<a href="/help/pages">Pages</a>', $html);
        $this->assertMatchesRegularExpression('/<a [^>]*target="_blank"[^>]*>the code/', $html);
    }

    /**
     * @param  string  $markdown
     * @return ReadingText
     */
    private static function read(string $markdown): ReadingText
    {
        return ReadingText::of($markdown, static fn (string $address): string => $address);
    }

    /**
     * @param  ReadingBlockData  $block
     * @return list<string>
     */
    private static function labelsOf(ReadingBlockData $block): array
    {
        return array_map(static fn (ReadingCodeData $code): string => $code->label->get(), $block->codes);
    }
}
