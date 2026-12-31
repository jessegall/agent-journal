<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Http\Support\LineBreakStyle;
use App\Http\Support\MarkdownBlock;
use App\Http\Support\SafeMarkdown;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SafeMarkdown::class)]
final class SafeMarkdownTest extends EngineTestCase
{
    public function test_an_indented_code_block_stands_apart_with_its_indentation_and_final_newline(): void
    {
        $code = implode("\n", ['first();', '  second();', '']);
        $markdown = implode("\n", ['Before.', '', '    first();', '      second();', '', 'After.']);

        $blocks = SafeMarkdown::blocksOf($markdown);
        $actual = array_map(static fn (MarkdownBlock $block): string|null => $block->code->getOrElse(null), $blocks);

        $this->assertSame([null, $code, null], $actual);

        $this->assertStringContainsString('Before.', (string) $blocks[0]->html->getOrElse(null));
        $this->assertStringContainsString('After.', (string) $blocks[2]->html->getOrElse(null));
    }

    public function test_a_fenced_code_block_keeps_the_language_it_names(): void
    {
        $blocks = SafeMarkdown::blocksOf(implode("\n", ['```PHP title', 'echo 1;', '```', '', '```', 'plain', '```']));

        $this->assertEquals([new Some('php'), new None()], array_column($blocks, 'language'));
    }

    public function test_a_fenced_code_block_says_the_line_of_a_file_it_starts_at(): void
    {
        $markdown = implode("\n", ['```ts lines=30-35', 'refund();', '```', '', '```ts', 'plain', '```']);
        $blocks = SafeMarkdown::blocksOf($markdown);

        $this->assertEquals(new Some(30), $blocks[0]->firstLine);
        $this->assertEquals(new None(), $blocks[1]->firstLine);
    }

    public function test_a_table_stands_in_a_box_that_can_scroll(): void
    {
        $markdown = implode("\n", ['| Name |', '|---|', '| Ada |']);

        foreach ([SafeMarkdown::htmlOf($markdown), SafeMarkdown::blocksOf($markdown)[0]->html->get()] as $html) {
            $this->assertStringStartsWith('<div class="tableWrapper"><table>', $html);
            $this->assertStringContainsString('<td>Ada</td>', $html);
        }
    }

    public function test_an_image_of_another_site_is_a_link_to_it_and_never_loaded(): void
    {
        $outside = '![a chart](https://elsewhere.example/seen.png)';

        $this->assertStringNotContainsString('<img', SafeMarkdown::htmlOf($outside));
        $this->assertStringNotContainsString('<img', SafeMarkdown::blocksOf($outside)[0]->html->get());
        $this->assertStringContainsString('href="https://elsewhere.example/seen.png"', SafeMarkdown::htmlOf($outside));
        $this->assertStringContainsString('>a chart</a>', SafeMarkdown::htmlOf($outside));
        $this->assertStringNotContainsString('<img', SafeMarkdown::htmlOf('![x](//elsewhere.example/seen.png)'));
        $this->assertStringNotContainsString('<img', SafeMarkdown::htmlOf("[{$outside}](https://elsewhere.example)"));
        $this->assertStringContainsString('<img', SafeMarkdown::htmlOf('![x](/files/chart.png)'));
    }

    public function test_a_line_break_joins_the_lines_of_a_file_and_stays_in_a_message(): void
    {
        $poem = implode("\n", ['Roses', 'Violets']);
        $keptBreak = '<br>'.PHP_EOL;
        $blocks = SafeMarkdown::blocksOf($poem, LineBreakStyle::Kept);

        $this->assertStringNotContainsString('<br>', SafeMarkdown::htmlOf($poem));
        $this->assertStringContainsString($keptBreak, SafeMarkdown::htmlOf($poem, LineBreakStyle::Kept));
        $this->assertStringContainsString($keptBreak, $blocks[0]->html->get());
    }

    public function test_each_paragraph_is_a_block_of_its_own_when_asked(): void
    {
        $markdown = implode("\n", ['One.', '', '- two', '- three', '', '```', 'run();', '```']);

        $blocks = SafeMarkdown::paragraphsOf($markdown);

        $this->assertCount(3, $blocks);
        $this->assertSame("run();\n", $blocks[2]->code->get());
    }

    public function test_a_code_block_inside_a_list_stays_in_the_html(): void
    {
        $markdown = implode("\n", ['- item', '', '  ```', '  inner();', '  ```']);

        $blocks = SafeMarkdown::blocksOf($markdown);

        $this->assertCount(1, $blocks);
        $this->assertNull($blocks[0]->code->getOrElse(null));
    }

    public function test_a_reference_link_still_resolves_across_a_code_block(): void
    {
        $markdown = implode("\n", [
            'See [the guide][guide].',
            '',
            '```',
            'run();',
            '```',
            '',
            '[guide]: https://example.com/guide',
        ]);

        $blocks = SafeMarkdown::blocksOf($markdown);

        $this->assertStringContainsString('href="https://example.com/guide"', (string) $blocks[0]->html->getOrElse(null));
    }

    public function test_a_link_that_leaves_the_journal_opens_in_a_new_tab(): void
    {
        $taskAddress = route('tasks.show', '7');

        $html = SafeMarkdown::htmlOf("[Laravel](https://laravel.com) [Task]({$taskAddress}) [Here](/tasks/7)");

        $this->assertSame(1, substr_count($html, 'target="_blank"'));
        $this->assertStringContainsString('<a rel="noopener noreferrer" target="_blank" href="https://laravel.com">', $html);
    }
}
