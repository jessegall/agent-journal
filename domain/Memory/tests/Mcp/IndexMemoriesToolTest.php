<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Mcp\Tools\IndexMemoriesTool;

#[ToolTest(IndexMemoriesTool::class)]
final class IndexMemoriesToolTest extends EngineTestCase
{
    public function test_your_active_memories_come_heaviest_first_a_page_at_a_time(): void
    {
        $this->asActor($this->newActor(), fn () => $this->remember('Elsewhere', 9));

        $this->actor();

        $this->remember('Detail', 2);
        $this->remember('Rule', 9);

        JournalServer::tool(IndexMemoriesTool::class, ['page_size' => 1])
            ->assertSee(['"text":"Rule"', '"total":2'])
            ->assertDontSee(['"text":"Detail"', 'Elsewhere']);

        JournalServer::tool(IndexMemoriesTool::class, ['filter' => 'faded'])->assertSee('"total":0');
        JournalServer::tool(IndexMemoriesTool::class, ['filter' => 'all'])->assertSee('"total":2');
    }

    /**
     * Makes a memory of the acting actor.
     */
    private function remember(string $text, int $weight): void
    {
        $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(text: $text, weight: $weight)));
    }
}
