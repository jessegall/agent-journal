<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tags\Mcp\Tools\ReadTagTool;
use Domain\Tags\Support\TagContentReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Tags\SeedsTagExamples;

/**
 * Proves which types and records the agent finds when reading a tag.
 */
#[TestSubject(TagContentReader::class)]
final class TagContentReaderTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsTagExamples;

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
}
