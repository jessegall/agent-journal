<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Mcp\Tools\IndexProfilesTool;
use Domain\Profiles\Tests\Support\SeedsProfiles;

#[ToolTest(IndexProfilesTool::class)]
final class IndexProfilesToolTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_profiles_come_a_page_at_a_time_and_the_main_agent_filter_narrows_them(): void
    {
        $this->actor();

        $this->profile(['name' => 'Reviewer']);

        $this->profile([
            'name' => 'Lead',
            'isMainAgent' => true,
        ]);

        JournalServer::tool(IndexProfilesTool::class, ['page_size' => 1])
            ->assertSee(['"name":"Lead"', '"pageSize":1'])
            ->assertDontSee('"name":"Reviewer"');

        JournalServer::tool(IndexProfilesTool::class, ['filter' => 'main-agent'])
            ->assertSee('"name":"Lead"')
            ->assertDontSee('"name":"Reviewer"');
    }
}
