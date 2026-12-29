<?php

declare(strict_types=1);

namespace Tests\Profiles;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\Attributes\AlwaysAvailable;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\States\ProfileRootState;
use Domain\Profiles\Tests\Support\DrivesProfiledAgent;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfileRootState::class)]
final class ProfileRootStateOfDomainsTest extends EngineTestCase
{
    use DrivesProfiledAgent;
    use RecordsNativeChildren;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->agent = $this->agentActor();
    }

    public function test_every_kept_tool_remains_available_under_a_restrictive_profile(): void
    {
        $access = new ProfileAccessData(tools: [ToolType::Read], journalTools: ['tasks_overview']);
        $tools = $this->app->make(ToolIndex::class)->namesWith(AlwaysAvailable::class);

        $this->assertCount(10, $tools);
        $this->assertTrue($access->refusalOfJournalTool('tasks_create')->isDefined());

        foreach ($tools as $name) {
            $this->assertTrue($access->refusalOfJournalTool($name)->isEmpty(), $name);
        }
    }

    public function test_a_profile_with_both_child_switches_off_refuses_a_dispatch_and_a_native_start(): void
    {
        $this->limitTo([]);

        $dispatch = $this->request('mcp__journal__agents_dispatch', ToolType::Journal);
        $native = $this->request('Agent', ToolType::Agent);

        $this->assertSame([HookDecision::Deny, HookDecision::Deny], [$dispatch->decision, $native->decision]);
        $this->assertSame(__('profiles.prompts.dispatch_off'), $native->reason->get());
    }
}
