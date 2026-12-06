<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Unit;

use App\Skills\Exceptions\MarkdownInvalid;
use App\Support\MarkdownText;
use PHPUnit\Framework\TestCase;

/**
 * A document body keeps every character but its line endings, refuses an unclosed code block, reads by sections and
 * renders to HTML that runs nothing.
 */
final class MarkdownTextTest extends TestCase
{
    private const string LATER_SECTIONS = <<<'TEXT'
        # Four
        d  

        # Five
        e

        TEXT;

    private const string REPLACED_THIRD = <<<'TEXT'
        # Three
        new third
        # Four
        TEXT;

    public function test_accents_emoji_and_shell_code_come_back_unchanged(): void
    {
        $body = <<<TEXT
        Caf\u{e9} \u{1F600}

        ```sh
        echo "\$HOME" | grep -v x
        ```

        TEXT;

        $this->assertSame($body, MarkdownText::body(str_replace("\n", "\r\n", $body))->text);
    }

    public function test_an_unclosed_code_block_is_refused_with_its_line(): void
    {
        $this->expectExceptionObject(MarkdownInvalid::unclosedCodeBlock(3));

        MarkdownText::body(<<<'TEXT'
        # Title

        ```php
        echo 1;

        TEXT);
    }

    public function test_a_setext_heading_is_in_the_outline(): void
    {
        $text = MarkdownText::body(<<<'TEXT'
        Intro

        Goal
        ====

        Text

        TEXT);

        $this->assertSame([null, 'Goal'], array_map(fn ($section) => $section->heading, $text->sections));
    }

    public function test_replacing_a_section_keeps_every_later_section_byte_for_byte(): void
    {
        $text = MarkdownText::body(<<<'TEXT'
        # One
        a
        # Two
        b
        # Three
        c
        # Four
        d  

        # Five
        e

        TEXT);

        $replaced = $text->withSectionReplaced(3, 'new third');

        $this->assertStringEndsWith(self::LATER_SECTIONS, $replaced->text);

        $this->assertStringContainsString(self::REPLACED_THIRD, $replaced->text);
    }

    public function test_a_script_tag_comes_out_escaped(): void
    {
        $html = MarkdownText::body("Hello <script>alert(1)</script>\n")->toSafeHtml();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_a_line_drawn_in_its_block_shows_its_emphasis_and_code_and_runs_nothing(): void
    {
        $html = MarkdownText::inlineHtmlOf('A **bold** `ls` <b>raw</b> [x](javascript:alert(1))');

        $this->assertSame(
            [true, true, false, false, false],
            [
                str_contains($html, '<strong>bold</strong>'),
                str_contains($html, '<code>ls</code>'),
                str_contains($html, '<p>'),
                str_contains($html, '<b>'),
                str_contains($html, 'javascript:'),
            ],
        );
    }
}
