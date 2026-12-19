<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Controllers\AddAgentProjectController;
use Domain\Projects\Tests\Support\SeedsAgentProjects;

#[Tests(AddAgentProjectController::class)]
final class AddAgentProjectControllerTest extends EngineTestCase
{
    use SeedsAgentProjects;

    public function test_the_agent_gets_the_project_and_not_the_user_who_added_it(): void
    {
        $this->actor();

        $atlas = $this->readyProject('/projects/atlas');
        $hermes = $this->readyProject('/projects/hermes');
        $agent = $this->agentWithProjects($atlas);

        $href = route('projects.agents.store', [
            'agent' => $agent->id,
            'project' => $hermes->id,
            'folder' => 'project-folder',
        ]);

        $this->from('/chats')->post($href)->assertRedirect('/chats')->assertInertiaFlash(
            'notice',
            __('projects.agent_projects.added'),
        );

        $this->assertSame([$hermes->id, $atlas->id], array_column($this->checkoutsOf($agent), 'project_id'));
    }
}
