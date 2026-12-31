<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Toolkits\Commands\AddAgentProgram\AddAgentProgramCommand;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Mcp\Tools\SaveCustomToolTool;
use Domain\Toolkits\Mcp\Tools\UpdateToolkitImageTool;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsAgentPrograms;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddAgentProgramCommand::class)]
final class AddAgentProgramTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use SeedsAccounts;
    use SeedsAgentPrograms;
    use UsesTestCatalogues;

    public function test_a_user_who_may_change_the_agent_gets_it_one_image_with_the_program_however_often_asked(): void
    {
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->observeTarget('codex');
        $this->observeTarget('claude');

        $user = $this->actor();
        $agent = $this->agentActor()->actorId();
        $this->importCatalogue('first');

        $command = new AddAgentProgramCommand($agent, 'demo', $user->actorId());

        $this->dispatch($command);
        $this->dispatch($command);

        $this->assertDatabaseCount('toolkit_images', 1);
        $this->assertSame(['demo-kit'], $this->programImage($agent, 'demo')->toolkits);
        $this->assertTrue($this->programImage($agent, 'demo')->is_program_awaited);
        $this->assertSame($user->actorId(), $this->programImage($agent, 'demo')->program_allowed_by->get());
    }

    public function test_the_agent_cannot_add_to_the_image_made_for_it(): void
    {
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->observeTarget('codex');
        $this->observeTarget('claude');

        $user = $this->actor();
        $agent = $this->agentActor();
        $this->importCatalogue('first');
        $this->dispatch(new AddAgentProgramCommand($agent->actorId(), 'demo', $user->actorId()));

        $image = $this->programImage($agent->actorId(), 'demo');

        $this->asActor($agent, function () use ($image): void {
            JournalServer::tool(UpdateToolkitImageTool::class, ['image' => $image->id, 'name' => 'Mine'])
                ->assertHasErrors();

            JournalServer::tool(SaveCustomToolTool::class, [
                'image' => $image->id,
                'name' => 'Mine',
                'lines' => 'RUN true',
                'check' => 'true',
            ])->assertHasErrors();
        });

        $this->assertSame(['demo-kit'], $this->programImage($agent->actorId(), 'demo')->toolkits);
    }

    public function test_only_a_user_who_may_change_the_agent_allows_a_program_of_the_catalogue(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor()->actorId();
        $stranger = $this->newActor()->actorId();
        $this->importCatalogue('first');

        $refused = [
            new AddAgentProgramCommand($agent, 'demo', $agent),
            new AddAgentProgramCommand($agent, 'demo', $stranger),
            new AddAgentProgramCommand($agent, 'demo-files', $user->actorId()),
            new AddAgentProgramCommand($agent, 'no-such-program', $user->actorId()),
        ];

        foreach ($refused as $command) {
            $this->assertThrows(fn () => $this->dispatch($command), ToolkitRefused::class);
        }

        $this->assertDatabaseCount('toolkit_images', 0);
    }
}
