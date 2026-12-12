<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Controllers\UpdateProjectLinkController;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsStore;

#[Tests(UpdateProjectLinkController::class)]
final class UpdateProjectLinkControllerTest extends EngineTestCase
{
    public function test_the_report_links_the_project_and_returns_its_key_and_copy(): void
    {
        config(['journal.projects.host_folder' => '/Users/someone/agent-journal/projects']);
        [$project, $code] = $this->waitingProject();

        $response = $this->withHeader('Authorization', "Bearer {$code}")
            ->post('/projects/link', ['folder' => '/Users/someone/journal']);

        $key = $project->currentLink()->get()->key()->get();
        $copy = "/Users/someone/agent-journal/projects/project-{$project->number}";
        $expected = "key={$key}\ncopy={$copy}";
        $response->assertOk()->assertSeeText($expected, false);
    }

    public function test_a_wrong_code_is_refused(): void
    {
        $this->waitingProject();
        $this->withExceptionHandling();

        $this->withHeader('Authorization', 'Bearer '.str_repeat('0', 64))
            ->post('/projects/link', ['folder' => '/Users/someone/journal'])
            ->assertForbidden();
    }

    /**
     * A project whose link waits, with the code it waits on.
     *
     * @return array{0: Project, 1: string}
     */
    private function waitingProject(): array
    {
        $actor = $this->actor();
        $projects = $this->domain(ProjectsStore::class);

        $created = $projects->create($actor, CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/projects/journal',
        ]));

        $projects->createLink($created->id);
        $project = Project::query()->findOrFail($created->id);

        return [
            $project,
            $project->currentLink()->get()->oneTimeCode()->get(),
        ];
    }
}
