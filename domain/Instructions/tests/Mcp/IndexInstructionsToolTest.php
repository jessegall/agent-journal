<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Instructions\Mcp\Tools\IndexInstructionsTool;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Domain\Instructions\Tests\Support\SeedsProposals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexInstructionsTool::class)]
final class IndexInstructionsToolTest extends EngineTestCase
{
    use SeedsInstructions;
    use SeedsProposals;

    public function test_the_instructions_come_a_page_at_a_time_newest_first_and_a_filter_narrows_them(): void
    {
        $this->instruction();

        $agent = $this->agentActor();

        $this->proposedBy($agent, 'Write in English.');

        $this->asActor($agent, function (): void {
            JournalServer::tool(IndexInstructionsTool::class, ['page_size' => 1])
                ->assertSee(['"text":"Write in English."', '"status":"proposed"', '"total":2'])
                ->assertDontSee(self::BODY);

            JournalServer::tool(IndexInstructionsTool::class, ['filter' => 'active'])
                ->assertSee([self::BODY, '"total":1']);

            JournalServer::tool(IndexInstructionsTool::class, ['filter' => 'proposed'])->assertSee('"total":1');
        });
    }
}
