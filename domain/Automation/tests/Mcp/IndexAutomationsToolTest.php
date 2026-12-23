<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Mcp\Tools\IndexAutomationsTool;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(IndexAutomationsTool::class)]
final class IndexAutomationsToolTest extends EngineTestCase
{
    use UsesAutomationTools;

    public function test_the_index_only_pages_the_automations_in_the_current_chat(): void
    {
        [$agent] = $this->workingHome();
        $automation = $this->createdBy($agent);

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(IndexAutomationsTool::class, [
                'number' => $automation->number,
                'filter' => 'on',
            ])
                ->assertHasNoErrors()->assertSee(['"title":"Release check"', '"total":1']);

            JournalServer::tool(IndexAutomationsTool::class, ['place' => 'inbox:other'])
                ->assertHasErrors([__('automation.refused.outside_home')]);
        });
    }

    public function test_matching_a_number_does_not_bypass_the_current_chat(): void
    {
        [$agent] = $this->workingHome();
        $automation = $this->createdBy($agent);
        $other = $this->domain(InboxesApi::class)->create(label: 'Other', members: [$agent]);

        $this->workInRun($agent, $other->id);

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(IndexAutomationsTool::class, ['number' => $automation->number])
                ->assertHasNoErrors()->assertSee('"total":0')->assertDontSee($automation->title);
        });
    }
}
