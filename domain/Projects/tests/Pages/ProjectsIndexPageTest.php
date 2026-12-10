<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Domain\Projects\ProjectsStore;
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
            ->component('projects/Index')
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

    private function project(): ProjectResource
    {
        return $this->domain(ProjectsStore::class)->create($this->actor(), new CreateProjectData('Agent journal', '/Users/someone/projects/agent-journal'));
    }
}
