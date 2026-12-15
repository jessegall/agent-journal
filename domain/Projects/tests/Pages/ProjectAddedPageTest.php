<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Pages\AddProject\ProjectAddedPage;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\ProjectsApi;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;

#[PageTest(ProjectAddedPage::class)]
final class ProjectAddedPageTest extends EngineTestCase
{
    public function test_the_last_step_shows_the_project_just_added_with_add_another_and_done(): void
    {
        config(['journal.projects.host_folder' => '/Users/someone/projects']);

        Bus::fake([InspectFolder::class]);

        $this->actor();

        $projects = $this->domain(ProjectsApi::class);

        $projects->create(CreateProjectData::from(['name' => 'Atlas', 'folder' => '/Users/someone/projects/atlas']));

        $projects->create(CreateProjectData::from([
            'name' => 'Borealis',
            'folder' => '/Users/someone/projects/borealis',
        ]));

        $this->get(route('projects.add.connected'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('openedDialog', 'projects.add.step')
            ->where('stepComponent.path', 'components/setups/ProjectsConnectedStep')
            ->where('layout.isFinished', true)
            ->where('layout.primary.label', __('projects.pages.add_project.done_label'))
            ->where('projectNames', ['Borealis'])
            ->where('anotherHref', route('projects.add'))
            ->where('nextHref', route('projects.index')));
    }
}
