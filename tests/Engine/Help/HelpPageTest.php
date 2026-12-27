<?php

declare(strict_types=1);

namespace Tests\Engine\Help;

use App\Engine\Help\HelpFrontMatter;
use App\Engine\Help\HelpPage;
use App\Engine\Options\Some;
use App\Engine\Texts\TextSection;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HelpPage::class)]
final class HelpPageTest extends EngineTestCase
{
    public function test_the_first_heading_is_the_title(): void
    {
        $page = HelpPage::of('tasks', 'start', "# Start a task\n\nA task is work.\n\n## First\n\nText.\n");

        $this->assertSame('tasks/start', $page->id());
        $this->assertSame('Start a task', $page->title);
    }

    public function test_a_page_without_a_heading_is_called_as_its_file(): void
    {
        $page = HelpPage::of('tasks', 'start-a-task', "- one\n- two\n");

        $this->assertSame(Str::headline('start-a-task'), $page->title);
    }

    public function test_a_heading_divides_the_page_and_a_line_in_a_code_example_does_not(): void
    {
        $code = "```sh\n## no heading\n```";
        $page = HelpPage::of('tasks', 'start', "# Start\n\nAbove.\n\n## First\n\n{$code}\n\n## Second\n\nEnd.");
        $sections = $page->sections();

        $this->assertSame(
            ['', 'First', 'Second'],
            array_map(static fn (TextSection $section): string => $section->heading->getOrElse(''), $sections),
        );

        $this->assertStringContainsString('## no heading', $sections[1]->text);
    }

    public function test_the_words_of_a_part_leave_out_code_marks_and_the_addresses_of_links(): void
    {
        $line = 'Read [the guide](guide.md).';
        $text = "> [!NOTE]\n> {$line}\n\n```sh\nnpm test\n```\n\n<details>\n<summary>More</summary>\nEnd.";
        $section = new TextSection(1, $text, new Some('First'));

        $this->assertStringContainsString(str_replace(['[', '](guide.md)'], '', $line), $section->prose());
        $this->assertStringContainsString('More', $section->prose());
        $this->assertDoesNotMatchRegularExpression('/npm|NOTE|guide\.md|<|```/', $section->prose());
        $this->assertStringStartsWith("First\n", $section->words());
    }

    public function test_the_lines_between_dashes_say_something_of_the_file_and_are_no_text(): void
    {
        $frontMatter = HelpFrontMatter::of("---\nposition: 20\nsubject:\n---\n\n# Start\n");

        $this->assertSame('20', $frontMatter->valueOf(HelpFrontMatter::POSITION)->get());
        $this->assertTrue($frontMatter->valueOf(HelpFrontMatter::SUBJECT)->isEmpty());
        $this->assertTrue($frontMatter->valueOf(HelpFrontMatter::ICON)->isEmpty());
        $this->assertSame("# Start\n", $frontMatter->body);
        $this->assertSame("# Start\n", HelpFrontMatter::of("# Start\n")->body);
    }
}
