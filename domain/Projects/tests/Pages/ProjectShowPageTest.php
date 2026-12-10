<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\ProjectsDomain;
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
            ->where('target.name', 'Agent journal'));
    }

    public function test_an_unknown_project_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/projects/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function project(): ProjectResource
    {
        return $this->domain(ProjectsDomain::class)->create($this->actor(), new CreateProjectData('Agent journal', '/Users/someone/projects/agent-journal'));
    }
}
