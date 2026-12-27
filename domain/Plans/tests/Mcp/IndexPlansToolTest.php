<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\IndexPlansTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexPlansTool::class)]
final class IndexPlansToolTest extends EngineTestCase
{
    public function test_the_plans_come_a_page_at_a_time_and_the_draft_filter_narrows_them(): void
    {
        $user = $this->actor();

        foreach (['Chat', 'Tasks'] as $title) {
            $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: $title, brief: 'All of it.')));
        }

        JournalServer::tool(IndexPlansTool::class, ['page_size' => 1])
            ->assertSee(['"title":"Tasks"', "\"owner\":\"{$user->name()}\"", '"total":2'])
            ->assertDontSee('"title":"Chat"');

        JournalServer::tool(IndexPlansTool::class, ['filter' => 'ended'])->assertSee('"total":0');
        JournalServer::tool(IndexPlansTool::class, ['filter' => 'draft'])->assertSee('"total":2');
    }
}
