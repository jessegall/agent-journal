<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\ProjectsStore;
use Domain\Projects\Resources\ProjectResource;
use Inertia\Testing\AssertableInertia;

#[Tests(ProjectShowPage::class)]
final class ProjectShowPageTest extends EngineTestCase
{
    public function test_the_project_shows_beside_the_list(): void
    {
        $project = $this->project();

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('projects/Index')
            ->where('selectedKey', $project->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.meta', "Project {$project->number}")
            ->where('reader.title', 'Agent journal')
            ->where('reader.fields.0.value', '/Users/someone/projects/agent-journal')
            ->where('frame.actions.secondary.0.dialog', 'projects.link')
            ->where('frame.forms.1.dialog', 'projects.link'));
    }

    public function test_an_unknown_project_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/projects/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    public function test_a_project_waiting_for_its_folder_says_so(): void
    {
        $project = $this->project();
        $this->post("/projects/{$project->id}/link");

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.state.label', ProjectLinkStatus::Waiting->label()));
    }

    private function project(): ProjectResource
    {
        $this->actor();

        return $this->domain(ProjectsStore::class)->create(CreateProjectData::from([
            'name' => 'Agent journal',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));
    }
}
