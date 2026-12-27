<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Http\Dialogs\AgentProjectsDialog;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentProjectsDialog::class)]
final class AgentProjectsDialogTest extends EngineTestCase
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
        $url = route('projects.index');

        $dialog = DialogReferenceData::forRecord(
            AgentProjectsDialog::class,
            $agent->id,
        );

        $this->assertDialog($url, $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.title', __('projects.agent_projects.title', ['agent' => $agent->name]))
            ->has('dialog.projects', 3)
            ->where('dialog.projects.0.line', __('projects.agent_projects.works_here', ['folder' => $folder]))
            ->where('dialog.projects.1.line', __('projects.agent_projects.beside', ['folder' => $folder]))
            ->where('dialog.projects.1.action.label', __('core.frontend.words.remove'))
            ->where('dialog.projects.2.action.label', __('projects.agent_projects.add')));
    }
}
