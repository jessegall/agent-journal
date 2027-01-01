<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Support\SharedText;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SharedText::class)]
final class SharedTextTest extends EngineTestCase
{
    private const string ID = '01mb65ab3cdefghjkmnpqrstvw';

    public function test_characters_nobody_sees_are_removed_and_counted_but_emoji_and_joiners_stay(): void
    {
        $text = $this->text();
        $family = "\u{1F468}\u{200D}\u{1F469}\u{200D}\u{1F467}";

        $html = $text->htmlOf("a\u{200B}b &#8203;c `x\u{3164}y`\n\n{$family} \u{0645}\u{06CC}\u{200C}\u{062E}");

        $this->assertStringContainsString('ab c <code>xy</code>', $html);
        $this->assertStringContainsString($family, $html);
        $this->assertStringContainsString("\u{06CC}\u{200C}\u{062E}", $html);
        $this->assertSame(3, $text->hiddenCount());
    }

    public function test_text_hidden_in_joiners_between_latin_letters_is_removed_and_counted(): void
    {
        $text = $this->text();
        $hidden = "p\u{200C}w\u{200D}=\u{200C}K\u{200D}estrel\u{200C}9";

        $plain = $text->plain($hidden);

        $this->assertSame('pw=Kestrel9', $plain);
        $this->assertSame(5, $text->hiddenCount());
    }

    public function test_selectors_other_spaces_and_blank_signs_are_removed_and_counted_but_keycaps_stay(): void
    {
        $text = $this->text();
        $keycap = "1\u{FE0F}\u{20E3}";

        $plain = $text->plain("a\u{00A0}b\u{2003}c 4\u{FE0F} 5\u{FE0E}\u{16FE4}\u{1D159} {$keycap}");

        $this->assertSame("a b c 4 5 {$keycap}", $plain);
        $this->assertSame(6, $text->hiddenCount());
    }

    public function test_references_are_replaced_by_their_shape_also_in_code_and_when_split_by_marks(): void
    {
        $text = $this->text();

        $html = $text->htmlOf(implode("\n\n", [
            'See task:'.self::ID.' and `task:'.self::ID.'` for @ben.',
            "```\nplugin:".self::ID." [[secret:01abc]]\n```",
            'Split: task:**'.self::ID.'**',
            'Open `https://journal.example/documents/1` or <https://elsewhere.example/a>.',
        ]));

        $this->assertStringNotContainsString(self::ID, $html);
        $this->assertStringNotContainsString('journal.example', $html);
        $this->assertStringNotContainsString('01abc', $html);
        $this->assertStringContainsString('[record]', $html);
        $this->assertStringContainsString('[person]', $html);
        $this->assertStringContainsString('[secret]', $html);
        $this->assertStringContainsString('[link]', $html);
        $this->assertStringContainsString('https://elsewhere.example/a', $html);
        $this->assertStringNotContainsString('<a ', $html);
        $this->assertSame('mail a@b.com', $text->plain('mail a@b.com'));
    }

    public function test_images_uploads_and_raw_html_are_left_out_and_counted(): void
    {
        $text = $this->text();

        $html = $text->htmlOf(
            '![one](https://elsewhere.example/pixel.png) ![two](/x.png) [file](/uploads/a.pdf)'
            ."\n\n<script>alert(1)</script>\n\n<form><input name=a></form>\n\n- [x] done\n\n## Head",
        );

        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<input', $html);
        $this->assertStringNotContainsString('file', $html);
        $this->assertStringContainsString('☑ done', $html);
        $this->assertStringContainsString('<h2 id="section-1">Head</h2>', $html);
        $this->assertSame(2, $text->htmlBlockCount());
        $this->assertSame(2, $text->imageCount());
        $this->assertSame(1, $text->attachmentCount());
    }

    public function test_a_link_into_the_journal_leaves_a_neutral_word_and_is_counted(): void
    {
        $text = $this->text();

        $html = $text->htmlOf(implode("\n\n", [
            '[Layoffs in March](/documents/'.self::ID.')',
            '[Ben Smith](user:'.self::ID.')',
            '[Salaries](https://journal.example/documents/12)',
            '[Plan](documents/12) and [kept words](https://elsewhere.example/a)',
            '[payslips.pdf](upload:'.self::ID.') [rota.xlsx](uploads/a/rota.xlsx) ![x](upload:'.self::ID.')',
        ]));

        foreach (['Layoffs', 'Ben Smith', 'Salaries', 'Plan', 'payslips', 'rota'] as $words) {
            $this->assertStringNotContainsString($words, $html);
        }

        $this->assertStringContainsString('kept words', $html);
        $this->assertSame(4, $text->journalLinkCount());
        $this->assertSame(3, $text->attachmentCount());
    }

    public function test_the_addresses_of_the_journal_and_private_ones_are_replaced_however_they_are_written(): void
    {
        $text = $this->text();

        foreach ([
            'journal.example/documents/12',
            'wss://journal.example/socket',
            '127.0.0.1:54700',
            '192.168.1.20:54700',
            'https://journal.example.',
            'http://[::1]:8000/a',
            'https://journal.local/inbox',
            'api.journal.example',
        ] as $address) {
            $this->assertStringStartsWith('at [link]', $text->plain("at {$address}"), $address);
        }

        $others = 'journal.example.org .env.local settings.local.json 8.8.8.8 elsewhere.example';

        $this->assertSame($others, $text->plain($others));
    }

    public function test_the_whole_name_of_a_user_or_agent_is_replaced_and_code_stays_otherwise(): void
    {
        $text = new SharedText([], ['Ben', 'Ben Smith']);

        $html = $text->htmlOf("Ask @Ben Smith and @carol.\n\n```\n@media print {} @Ben Smith\n```\n\nUse `@media`.");

        $this->assertStringContainsString('Ask [person] and [person].', $html);
        $this->assertStringContainsString('@media print {} [person]', $html);
        $this->assertStringContainsString('<code>@media</code>', $html);
        $this->assertStringNotContainsString('Smith', $html);
    }

    public function test_words_hidden_in_unused_characters_and_between_box_drawing_lines_are_removed_and_counted(): void
    {
        $text = $this->text();

        $plain = $text->plain("a\u{FFF0}\u{FFF8}b ├\u{200D}──\u{FE0F}─ \u{2D7F}\u{1107F}");

        $this->assertSame('ab ├─── ', $plain);
        $this->assertSame(6, $text->hiddenCount());
    }

    public function test_emoji_persian_and_tree_lines_stay_as_written(): void
    {
        $kept = implode(' ', [
            "\u{1F468}\u{200D}\u{1F469}\u{200D}\u{1F467}",
            "\u{1F3F3}\u{FE0F}\u{200D}\u{1F308}",
            "\u{2764}\u{FE0F}\u{200D}\u{1F525}",
            "1\u{FE0F}\u{20E3}",
            "\u{1F469}\u{1F3FD}\u{200D}\u{1F4BB}",
            "\u{0645}\u{06CC}\u{200C}\u{062E}",
            '├──',
        ]);
        $text = $this->text();

        $this->assertSame($kept, $text->plain($kept));
        $this->assertSame(0, $text->hiddenCount());
    }

    public function test_spaces_between_words_and_at_the_end_of_code_lines_carry_nothing(): void
    {
        $html = $this->text()->htmlOf("one  two&#32;&#32;three\n\n```\nfirst \t\n  second  \n```");

        $this->assertStringContainsString('one two three', $html);
        $this->assertStringContainsString("first\n  second\n", $html);
    }

    public function test_a_name_over_two_lines_wide_spaces_or_marks_is_replaced_whole(): void
    {
        foreach (["@Ben\nSmith", '@Ben  Smith', "@Ben\u{00A0}Smith", '@Ben *Smith*', '@**Ben** Smith'] as $mention) {
            $html = new SharedText([], ['Ben Smith'])->htmlOf("Ask {$mention} today.");

            $this->assertStringNotContainsString('Smith', $html, $mention);
        }
    }

    public function test_a_title_in_a_link_written_out_in_a_summary_or_code_or_to_a_number_goes(): void
    {
        $text = $this->text();

        $plain = $text->plain('See [Layoffs](/documents/'.self::ID.').');
        $html = $text->htmlOf('`[Salaries](user:'.self::ID.')` and [Rota](https://203.0.113.5/documents/3)');

        foreach (['Layoffs', 'Salaries', 'Rota'] as $title) {
            $this->assertStringNotContainsString($title, $plain.$html);
        }
    }

    public function test_encoded_unspecified_and_bare_addresses_are_replaced_and_a_one_word_host_needs_a_scheme(): void
    {
        $text = new SharedText(['journal']);

        foreach (['https%3A%2F%2Fjournal%2Fa', '0.0.0.0:54700', 'fd12:3456::1', '::1', 'http://journal/a',
            'journal:54700'] as $address) {
            $this->assertStringNotContainsString($address, $text->plain("at {$address}"), $address);
        }

        $this->assertSame('The journal of Friday', $text->plain('The journal of Friday'));
    }

    /**
     * A cleaner for a journal opened at one address.
     */
    private function text(): SharedText
    {
        return new SharedText(['journal.example']);
    }
}
