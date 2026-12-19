<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Support\MarkdownBlock;
use App\Http\Support\SafeMarkdown;

#[EngineTest(SafeMarkdown::class)]
final class SafeMarkdownTest extends EngineTestCase
{
    public function test_an_indented_code_block_stands_apart_with_its_indentation_and_final_newline(): void
    {
        $code = implode("\n", ['first();', '  second();', '']);
        $markdown = implode("\n", ['Before.', '', '    first();', '      second();', '', 'After.']);

        $blocks = SafeMarkdown::blocksOf($markdown);

        $this->assertSame([
            null,
            $code,
            null,
        ], array_map(static fn (MarkdownBlock $block): string|null => $block->code->getOrElse(null), $blocks));

        $this->assertStringContainsString('Before.', (string) $blocks[0]->html->getOrElse(null));
        $this->assertStringContainsString('After.', (string) $blocks[2]->html->getOrElse(null));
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
}
