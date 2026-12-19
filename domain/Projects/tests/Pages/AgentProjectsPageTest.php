<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Http\Pages\AgentProjectsPage;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Inertia\Testing\AssertableInertia;

#[PageTest(AgentProjectsPage::class)]
final class AgentProjectsPageTest extends EngineTestCase
{
    use SeedsAgentProjects;

    public function test_the_dialog_lists_the_agent_s_projects_with_remove_and_the_others_with_add(): void
    {
        $this->actor();

        $agent = $this->agentWithProjects(
            $this->readyProject('/projects/atlas'),
            $this->readyProject('/projects/hermes'),
        );

        $this->readyProject('/projects/apollo');

        $folder = FolderMode::ProjectFolder->label();

        $this->get(route('projects.agents', $agent->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dialog/Index')
            ->where('dialog.title', __('projects.agent_projects.title', ['agent' => $agent->name]))
            ->where('dialog.closeHref', route('agents.show', $agent->id))
            ->where('body.path', 'components/project/AgentProjects')
            ->has('agentProjects.projects', 3)
            ->where('agentProjects.projects.0.line', __('projects.agent_projects.works_here', ['folder' => $folder]))
            ->where('agentProjects.projects.1.line', __('projects.agent_projects.beside', ['folder' => $folder]))
            ->where('agentProjects.projects.1.action.label', __('projects.agent_projects.remove'))
            ->where('agentProjects.projects.2.action.label', __('projects.agent_projects.add')));
    }
}
