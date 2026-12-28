<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Http\Dialogs\AgentProjectsDialog;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentProjectsDialog::class)]
final class AgentProjectsDialogTest extends EngineTestCase
{
    use CountsDatabaseQueries;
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

    public function test_the_held_projects_are_read_in_one_query(): void
    {
        $this->actor();

        $agent = $this->agentWithProjects(
            $this->readyProject('/projects/one'),
            $this->readyProject('/projects/two'),
            $this->readyProject('/projects/three'),
        );

        $dialog = DialogReferenceData::forRecord(AgentProjectsDialog::class, $agent->id);

        $queries = $this->queriesOn('projects', fn () => $this->assertDialog(
            route('projects.index'),
            $dialog,
            fn (AssertableInertia $page) => $page->has('dialog.projects', 3),
        ));

        $this->assertCount(1, $this->projectsReadByIdIn($queries));
    }

    /**
     * The queries that read projects by their id alone, as those of the checkouts are.
     *
     * @param  list<string>  $queries
     * @return list<string>
     */
    private function projectsReadByIdIn(array $queries): array
    {
        return array_values(array_filter(
            $queries,
            static fn (string $sql): bool => str_starts_with($sql, 'select * from "projects" where "projects"."id"'),
        ));
    }
}
