<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Controllers\LinkProjectFolderController;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;

#[Tests(LinkProjectFolderController::class)]
final class LinkProjectFolderControllerTest extends EngineTestCase
{
    public function test_the_report_links_the_folder_and_answers_with_its_key(): void
    {
        [$project, $code] = $this->waitingProject();

        $response = $this->withHeader('Authorization', "Bearer {$code}")
            ->post('/projects/link', [
                'machine' => 'laptop',
                'folder' => '/Users/someone/journal',
            ]);

        $link = $project->fresh()->findLink()->get();
        $key = $link->key()->get();

        $response->assertOk()->assertSeeText("key={$key}");
        $this->assertSame('/Users/someone/journal', $link->folder->get());
    }

    public function test_a_wrong_code_is_refused(): void
    {
        $this->waitingProject();

        $this->withExceptionHandling();

        $this->withHeader('Authorization', 'Bearer '.str_repeat('0', 64))
            ->post('/projects/link', [
                'machine' => 'laptop',
                'folder' => '/Users/someone/journal',
            ])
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
        $projects = $this->domain(ProjectsApi::class);

        $created = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $this->dispatch(new CreateProjectLinkCommand($created->id));

        $project = Project::query()->findOrFail($created->id);

        return [$project, $project->findLink()->get()->oneTimeCode()->get()];
    }
}
