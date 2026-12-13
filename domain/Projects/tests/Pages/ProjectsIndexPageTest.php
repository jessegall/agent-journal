<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Resources\ProjectResource;
use Inertia\Testing\AssertableInertia;

#[Tests(ProjectsIndexPage::class)]
final class ProjectsIndexPageTest extends EngineTestCase
{
    public function test_the_projects_show_newest_number_first(): void
    {
        $this->project();

        $newest = $this->project();

        $this->get('/projects')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Projects')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    public function test_the_page_offers_a_new_project_action(): void
    {
        $this->actor();

        $this->get('/projects')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.label', 'New project')
            ->where('frame.actions.primary.dialog', 'projects.create'));
    }

    public function test_the_page_sends_its_creation_form(): void
    {
        $this->actor();

        $this->get('/projects')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.forms.0.dialog', 'projects.create')
            ->where('frame.forms.0.title', 'New project')
            ->where('frame.forms.0.url', ReaderActionAddress::withoutRecord(CreateProjectCommand::class))
            ->where('frame.forms.0.fields.0.name', 'name'));
    }

    public function test_an_item_offers_its_project_s_actions_only_on_its_menu_s_reload(): void
    {
        $project = $this->project();

        $this->get("/projects?record={$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.hasActions', true)
            ->missing('recordActions')
            ->reloadOnly('recordActions', fn (AssertableInertia $reload) => $reload
                ->where('recordActions.forms.0.dialog', 'projects.connect')
                ->where('recordActions.forms.1.dialog', 'projects.link')
                ->where('recordActions.actions.0.label', __('projects.actions.check_files'))
                ->where('recordActions.actions.3.label', __('projects.actions.unlink', ['folder' => 'agent-journal']))
                ->where('recordActions.delete.label', 'Delete')
                ->where('recordActions.delete.isDangerous', true)
                ->where('recordActions.delete.method', 'post')));
    }

    private function project(): ProjectResource
    {
        $this->actor();

        return $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Agent journal',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));
    }
}
