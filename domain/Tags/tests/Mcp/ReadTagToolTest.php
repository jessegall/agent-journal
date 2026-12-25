<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tags\Mcp\Tools\ReadTagTool;
use Domain\Tags\Tests\Support\SeedsTags;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(ReadTagTool::class)]
final class ReadTagToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsTags;

    public function test_a_word_gives_the_records_of_each_sort_that_the_agent_finds(): void
    {
        $this->actor();

        $task = $this->task('Count the parts');
        $document = $this->document('Stock list');

        $hidden = $this->document('Pay');

        $this->tag('stock', $task, $document, $hidden);

        $this->hide($hidden);

        $this->asActor($this->agentActor(), function () use ($task, $document): void {
            JournalServer::tool(ReadTagTool::class, ['tag' => 'STOCK'])
                ->assertSee(['"tag":"stock"', '"total":2', $task, 'Count the parts', $document, 'Stock list'])
                ->assertDontSee('Pay');

            JournalServer::tool(ReadTagTool::class, [
                'tag' => 'stock',
                'type' => 'task',
            ])
                ->assertSee($task)
                ->assertDontSee($document);
        });
    }

    public function test_the_second_page_holds_what_the_first_leaves_out(): void
    {
        $this->actor();

        $tasks = array_map(fn (int $number): string => $this->task("Part {$number}"), range(1, 21));

        $this->tag('stock', ...$tasks);

        JournalServer::tool(ReadTagTool::class, ['tag' => 'stock'])->assertSee($tasks[20])->assertDontSee($tasks[0]);

        JournalServer::tool(ReadTagTool::class, [
            'tag' => 'stock',
            'type' => 'task',
            'page' => 2,
        ])
            ->assertSee($tasks[0])
            ->assertDontSee($tasks[1]);
    }

    public function test_a_word_that_is_no_tag_is_answered_with_the_tags_that_look_like_it(): void
    {
        $this->actor();

        $task = $this->task();

        foreach (['documents', 'docs', 'prices'] as $name) {
            $this->tag($name, $task);
        }

        JournalServer::tool(ReadTagTool::class, ['tag' => 'doc'])->assertHasErrors([
            __('tags.refused.unknown', ['name' => 'doc']),
            __('tags.prompts.refused.alike', ['names' => 'docs, documents']),
        ]);

        JournalServer::tool(ReadTagTool::class, ['tag' => 'colour'])
            ->assertHasErrors([__('tags.prompts.refused.unknown')]);
    }
}
