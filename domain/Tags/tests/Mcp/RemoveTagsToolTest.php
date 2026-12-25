<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Tags\Mcp\Tools\RemoveTagsTool;
use Domain\Tags\Models\Tag;
use Domain\Tags\Tests\Support\SeedsTags;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(RemoveTagsTool::class)]
final class RemoveTagsToolTest extends EngineTestCase
{
    use SeedsTags;

    public function test_the_records_lose_the_tags_and_a_word_that_is_none_leaves_them_all(): void
    {
        $this->actor();

        $task = $this->task();
        $document = $this->document();
        $stock = $this->tag('stock', $task, $document);
        $prices = $this->tag('prices', $task);

        JournalServer::tool(RemoveTagsTool::class, [
            'records' => [$task],
            'names' => ['stock', 'colours'],
        ])->assertHasErrors([__('tags.refused.unknown', ['name' => 'colours'])]);

        $this->assertDatabaseCount('tagged_records', 3);

        JournalServer::tool(RemoveTagsTool::class, [
            'records' => [$task],
            'names' => ['Stock', 'prices'],
        ])->assertOk();

        $this->assertSame(1, Tag::query()->findOrFail($stock->id)->taggedRecords()->count());
        $this->assertSame(0, Tag::query()->findOrFail($prices->id)->taggedRecords()->count());
    }
}
