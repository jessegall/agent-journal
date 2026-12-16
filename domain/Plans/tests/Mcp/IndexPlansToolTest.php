<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\IndexPlansTool;
use Domain\Plans\PlansApi;

#[ToolTest(IndexPlansTool::class)]
final class IndexPlansToolTest extends EngineTestCase
{
    public function test_the_plans_come_a_page_at_a_time_and_the_draft_filter_narrows_them(): void
    {
        $this->actor();

        foreach ([
            'Chat',
            'Tasks',
        ] as $title) {
            $this->domain(PlansApi::class)->create(CreatePlanData::from(['title' => $title, 'brief' => 'All of it.']));
        }

        JournalServer::tool(IndexPlansTool::class, ['page_size' => 1])
            ->assertSee(['"title":"Tasks"', '"total":2'])
            ->assertDontSee('"title":"Chat"');

        JournalServer::tool(IndexPlansTool::class, ['filter' => 'ended'])->assertSee('"total":0');
        JournalServer::tool(IndexPlansTool::class, ['filter' => 'draft'])->assertSee('"total":2');
    }
}
