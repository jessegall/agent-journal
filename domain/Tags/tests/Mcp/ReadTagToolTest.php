<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tags\Mcp\Tools\ReadTagTool;
use Domain\Tags\Tests\Support\SeedsTags;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadTagTool::class)]
final class ReadTagToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsTags;

    public function test_a_word_gives_matching_records_the_agent_finds(): void
    {
        $this->actor();

        $bookmark = $this->bookmarkReference(title: 'Count the parts');
        $otherBookmark = $this->bookmarkReference(title: 'Stock list');

        $hidden = $this->bookmarkReference(title: 'Pay');

        $this->tag('stock', $bookmark, $otherBookmark, $hidden);

        $this->hideBookmark($hidden);

        $this->asActor($this->agentActor(), function () use ($bookmark, $otherBookmark): void {
            JournalServer::tool(ReadTagTool::class, ['tag' => 'STOCK'])
                ->assertSee(['"tag":"stock"', '"total":2', $bookmark, 'Count the parts', $otherBookmark, 'Stock list'])
                ->assertDontSee('Pay');
        });
    }

    public function test_the_second_page_holds_what_the_first_leaves_out(): void
    {
        $this->actor();

        $bookmarks = array_map(fn (int $number): string => $this->bookmarkReference(title: "Part {$number}"), range(1, 21));

        $this->tag('stock', ...$bookmarks);

        JournalServer::tool(ReadTagTool::class, ['tag' => 'stock'])->assertSee($bookmarks[20])->assertDontSee($bookmarks[0]);

        JournalServer::tool(ReadTagTool::class, [
            'tag' => 'stock',
            'type' => 'bookmark',
            'page' => 2,
        ])
            ->assertSee($bookmarks[0])
            ->assertDontSee($bookmarks[1]);
    }

    public function test_a_word_that_is_no_tag_is_answered_with_the_tags_that_look_like_it(): void
    {
        $this->actor();

        $bookmark = $this->bookmarkReference();

        foreach (['documents', 'docs', 'prices'] as $name) {
            $this->tag($name, $bookmark);
        }

        JournalServer::tool(ReadTagTool::class, ['tag' => 'doc'])->assertHasErrors([
            __('tags.refused.unknown', ['name' => 'doc']),
            __('tags.prompts.refused.alike', ['names' => 'docs, documents']),
        ]);

        JournalServer::tool(ReadTagTool::class, ['tag' => 'colour'])
            ->assertHasErrors([__('tags.prompts.refused.unknown')]);
    }
}
