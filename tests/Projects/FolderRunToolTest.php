<?php

declare(strict_types=1);

namespace Tests\Projects;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\JournalServer;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Projects\Mcp\Tools\FolderRunTool;
use Domain\Projects\ProjectsDomain;
use Domain\Projects\Tests\Support\PlaysFolderMachine;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ProfilesDomain::class)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
#[TestSubject(FolderRunTool::class)]
final class FolderRunToolTest extends EngineTestCase
{
    use PlaysFolderMachine;
    use SeedsProfiles;

    public function test_an_agent_that_only_reads_is_refused_a_command_that_changes_files(): void
    {
        [, $agent] = $this->agentOnMachine();
        $profile = $this->profile(['access' => ['onlyReads' => true]]);
        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

        $this->asActor($agent, fn () => JournalServer::tool(FolderRunTool::class, ['line' => 'touch made']))
            ->assertHasErrors([__('profiles.prompts.only_reads')]);
        $this->asActor($agent, fn () => JournalServer::tool(FolderRunTool::class, ['line' => 'ls']))
            ->assertOk();

        $this->assertFileDoesNotExist("{$this->machineFolder}/made");
    }
}
