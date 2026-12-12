<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Controllers\CreateProjectLinkController;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsStore;

#[Tests(CreateProjectLinkController::class)]
final class CreateProjectLinkControllerTest extends EngineTestCase
{
    public function test_a_post_makes_the_link_line_and_goes_back_with_a_notice(): void
    {
        $actor = $this->actor();

        $created = $this->domain(ProjectsStore::class)->create($actor, CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/projects/journal',
        ]));

        $response = $this->from("/projects/{$created->id}")->post("/projects/{$created->id}/link");

        $project = Project::query()->findOrFail($created->id);
        $notice = $project->asResource()->linkLineNotice();
        $response->assertRedirect("/projects/{$created->id}")->assertInertiaFlash('notice', $notice);
        $this->assertTrue($project->currentLink()->isDefined());
    }
}
