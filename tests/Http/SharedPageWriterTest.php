<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\SharedPageRefused;
use App\Engine\Records\SharedPage;
use App\Http\Support\SharedPageCheck;
use App\Http\Support\SharedPageFile;
use App\Http\Support\SharedPageWriter;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SharedPageWriter::class)]
final class SharedPageWriterTest extends EngineTestCase
{
    public function test_the_file_holds_the_cleaned_title_summary_text_and_outline_and_nothing_else_to_load(): void
    {
        $file = $this->write(
            title: str_repeat('a', 200),
            summary: "Sum\u{200B}mary",
            body: "## One\n\n| a |\n|---|\n| b |\n\n### Two\n\n<form><input type=hidden value=x></form>\n\n"
                ."![p](https://elsewhere.example/p.png)\n\n```html\n<script>alert(1)</script>\n```",
        );

        $this->assertStringContainsString('<h1>'.str_repeat('a', 200).'</h1>', $file->html);
        $this->assertStringContainsString('<p class="summary">Summary</p>', $file->html);
        $this->assertStringContainsString('<a href="#section-2">Two</a>', $file->html);
        $this->assertStringContainsString('&lt;script&gt;', $file->html);
        $this->assertDoesNotMatchRegularExpression('~<(script|form|input|img|link|iframe)\b~', $file->html);
        $this->assertDoesNotMatchRegularExpression('~animation|transition|url\(|@import~', $file->html);
        $this->assertSame(1, $file->hidden);
        $this->assertSame(1, $file->images);
    }

    public function test_a_first_heading_hashes_and_run_names_do_not_stop_a_page(): void
    {
        $commit = str_repeat('0123456789', 4);
        $sha = str_repeat('0a1b2c3d', 8);

        $file = $this->write(
            title: 'The plan',
            body: "# Plan\n\n{$commit} {$sha}\n\n`run_01mb65ab3cdefghjkmnpqrstvw`\n\n# Then",
        );

        $this->assertStringContainsString('<h1 id="section-1">Plan</h1>', $file->html);
        $this->assertStringContainsString("{$commit} {$sha}", $file->html);
        $this->assertStringContainsString('<code>run_[record]</code>', $file->html);
    }

    public function test_a_first_heading_that_repeats_the_title_is_left_out_of_the_page_and_its_contents(): void
    {
        $file = $this->write(title: 'Friday  delivery', body: "# friday **Delivery**\n\n## One\n\n## Two");

        $this->assertSame(1, substr_count(mb_strtolower($file->words), 'friday delivery'));
        $this->assertStringNotContainsString('<a href="#section-1">friday', $file->html);
        $this->assertStringContainsString('<a href="#section-1">One</a>', $file->html);
    }

    public function test_a_title_alone_makes_a_page(): void
    {
        $file = $this->write(title: 'Only a title <b>');

        $this->assertStringContainsString('<h1>Only a title &lt;b&gt;</h1>', $file->html);
    }

    public function test_a_page_over_five_megabytes_is_refused(): void
    {
        $this->assertThrows(
            fn () => $this->write(title: 'Large', body: str_repeat('word ', 1_100_000)),
            SharedPageRefused::class,
        );
    }

    public function test_the_last_check_refuses_what_loads_hides_or_names_a_record(): void
    {
        foreach ([
            '<img src="a">',
            '<a href="https://elsewhere.example">a</a>',
            '<p style="x">a</p>',
            '<input type="hidden">',
            "<p>a\u{200B}b</p>",
            '<p>01mb65ab3cdefghjkmnpqrstvw</p>',
            '<p>journal.example/documents</p>',
            '<p>192.168.1.20:54700</p>',
        ] as $body) {
            $this->assertFalse(SharedPageCheck::passes($body, ['journal.example']), $body);
        }
    }

    /**
     * The file of a page with these texts.
     */
    private function write(string $title, string $summary = '', string $body = ''): SharedPageFile
    {
        $page = SharedPage::reader($title, new Some($summary), new Some($body));

        return $this->app->make(SharedPageWriter::class)->write($page, ['journal.example']);
    }
}
