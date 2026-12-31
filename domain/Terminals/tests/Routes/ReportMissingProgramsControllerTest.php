<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use Domain\Projects\Models\Project;
use Domain\Terminals\Http\Controllers\ReportMissingProgramsController;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReportMissingProgramsController::class)]
final class ReportMissingProgramsControllerTest extends EngineTestCase
{
    use LinksFolders;

    public function test_a_machine_without_a_program_is_noted_on_the_link_of_its_folder(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->withToken($key)->post(route('terminals.programs_missing'))->assertNoContent();

        $link = Project::query()->firstOrFail()->findLink()->get();

        $this->assertTrue($link->programs_missing_at->isDefined());
    }
}
