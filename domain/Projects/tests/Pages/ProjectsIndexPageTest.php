<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Domain\Projects\ProjectsDomain;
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

    private function project(): ProjectResource
    {
        return $this->domain(ProjectsDomain::class)->create($this->actor(), new CreateProjectData('Agent journal', '/Users/someone/projects/agent-journal'));
    }
}
