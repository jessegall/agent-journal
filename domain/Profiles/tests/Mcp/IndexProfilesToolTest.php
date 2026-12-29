<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Profiles\Mcp\Tools\IndexProfilesTool;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexProfilesTool::class)]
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

    public function test_an_agent_reads_which_addresses_a_profile_may_reach(): void
    {
        $this->actor();

        $this->profile(['access' => ['addresses' => [['address' => '203.0.113.7', 'port' => 22]]]]);

        JournalServer::tool(IndexProfilesTool::class, [])->assertSee('"addresses":["203.0.113.7:22"]');
    }

    public function test_the_brief_comes_only_with_the_one_profile_asked_for_by_its_number(): void
    {
        $this->actor();

        $profile = $this->profile(['name' => 'Reviewer', 'brief' => 'Read every changed line.']);

        JournalServer::tool(IndexProfilesTool::class, [])->assertDontSee('Read every changed line.');

        JournalServer::tool(IndexProfilesTool::class, ['number' => $profile->number])
            ->assertSee('Read every changed line.');
    }
}
