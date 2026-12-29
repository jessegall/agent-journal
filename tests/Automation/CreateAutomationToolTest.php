<?php

declare(strict_types=1);

namespace Tests\Automation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\JournalServer;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Mcp\Tools\CreateAutomationTool;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\WorkAccess;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(AutomationDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
#[TestSubject(CreateAutomationTool::class)]
final class CreateAutomationToolTest extends EngineTestCase
{
    use MakesAutomations;
    use SeedsProfiles;
    use UsesAutomationTools;

    public function test_the_check_of_an_agent_that_only_reads_may_not_change_files(): void
    {
        [$agent] = $this->workingHome();
        $definition = self::creation();
        $definition['trigger'] = [
            'type' => 'check',
            'explanation' => 'Removes the build.',
            'target' => $this->sharedDesk(),
            'command' => 'rm -rf build',
            'everyMinutes' => 5,
        ];

        $this->asActor($agent, static function () use ($definition): void {
            JournalServer::tool(CreateAutomationTool::class, $definition)->assertHasNoErrors();
        });

        $automation = Automation::query()->sole();
        $this->assertTrue($this->domain(WorkAccess::class)->allows($automation));

        $profile = $this->profile(['access' => ['onlyReads' => true]]);
        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

        $this->assertFalse($this->domain(WorkAccess::class)->allows($automation->refresh()));

        $definition['requestKey'] = 'again';

        $this->asActor($agent, static function () use ($definition): void {
            JournalServer::tool(CreateAutomationTool::class, $definition)
                ->assertHasErrors([__('profiles.prompts.only_reads')]);
        });

        $this->assertDatabaseCount('automations', 1);
    }
}
