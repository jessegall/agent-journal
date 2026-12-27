<?php

declare(strict_types=1);

namespace Tests\Projects;

use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Docker\Dto\DiskSpace;
use App\Enums\Icon;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\ProjectSourceType;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsLinks;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectsIndexPage::class)]
final class ProjectsOfServicesTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_a_project_shows_what_it_is_and_where_its_files_come_from(): void
    {
        $this->actor();

        $linked = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Shop')));
        $linkedProject = Project::query()->findOrFail($linked->id);

        $this->sendReport($linkedProject, $this->linkOf($linkedProject)->oneTimeCode()->get());

        $folder = $linkedProject->refresh()->linkedFolder()->get();

        $disk = $this->createStub(VolumeDiskReader::class);
        $disk->method('space')->willReturn(new DiskSpace(100_000_000_000, 100_000_000_000));
        $this->app->instance(VolumeDiskReader::class, $disk);

        Queue::fake();

        $this->dispatch(
            new CreateProjectCommand(
                CreateProjectData::new(name: 'hello', remote: 'https://github.com/someone/hello.git'),
            ),
        );

        $this->get('/projects')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.icon', Icon::Github->value)
            ->where('results.items.0.lineType', ProjectSourceType::Repository->label())
            ->where('results.items.0.line', 'someone/hello')
            ->where('results.items.1.icon', Icon::Laptop->value)
            ->where('results.items.1.lineType', ProjectSourceType::Machine->label())
            ->where('results.items.1.line', $folder));
    }
}
