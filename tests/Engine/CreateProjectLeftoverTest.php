<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Projects\Commands\CreateProjectLeftover\CreateProjectLeftoverCommand;
use App\Engine\Projects\Data\CreateProjectLeftoverData;
use App\Engine\Projects\Events\ProjectLeftoverCreated;
use App\Engine\Projects\Models\ProjectLeftover;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Str;

#[EngineTest(CreateProjectLeftoverCommand::class)]
final class CreateProjectLeftoverTest extends EngineTestCase
{
    public function test_what_is_left_of_a_deleted_project_is_kept_with_who_deleted_it(): void
    {
        $actorId = $this->actor()->getKey();
        $projectId = Str::lower((string) Str::ulid());

        $this->recordEvents();

        $data = CreateProjectLeftoverData::from([
            'projectName' => 'Atlas',
            'projectNumber' => 3,
            'backups' => [],
            'volumes' => [],
            'folderGrants' => [
                '01JAAAAAAAAAAAAAAAAAAAAAAA',
            ],
        ]);

        $created = $this->dispatch(new CreateProjectLeftoverCommand($projectId, $data));
        $left = ProjectLeftover::query()->findOrFail($created->id);

        $this->assertSame($actorId, $left->actor_id);
        $this->assertSame('Atlas', $left->project_name);
        $this->assertFalse($left->is_cleaned);
        $this->assertRaised(ProjectLeftoverCreated::class);
    }
}
