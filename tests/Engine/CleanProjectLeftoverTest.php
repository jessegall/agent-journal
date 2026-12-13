<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Projects\Commands\CleanProjectLeftover\CleanProjectLeftoverCommand;
use App\Engine\Projects\Commands\CreateProjectLeftover\CreateProjectLeftoverCommand;
use App\Engine\Projects\Data\CreateProjectLeftoverData;
use App\Engine\Projects\Events\ProjectLeftoverCleaned;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Str;

#[EngineTest(CleanProjectLeftoverCommand::class)]
final class CleanProjectLeftoverTest extends EngineTestCase
{
    public function test_a_deleted_project_whose_leftovers_are_gone_is_marked_cleaned(): void
    {
        $this->actor();

        $data = CreateProjectLeftoverData::from([
            'projectName' => 'Atlas',
            'projectNumber' => 3,
            'backups' => [],
            'volumes' => [],
            'folderGrants' => [],
        ]);

        $projectId = Str::lower((string) Str::ulid());
        $created = $this->dispatch(new CreateProjectLeftoverCommand($projectId, $data));

        $this->recordEvents();

        $cleaned = $this->dispatch(new CleanProjectLeftoverCommand($created->id));

        $this->assertTrue($cleaned->isCleaned);
        $this->assertRaised(ProjectLeftoverCleaned::class);
    }
}
