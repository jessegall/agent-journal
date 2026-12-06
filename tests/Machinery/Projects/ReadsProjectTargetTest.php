<?php

declare(strict_types=1);

namespace Tests\Machinery\Projects;

use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectTarget;
use App\Projects\ReadsProjectTarget;
use Tests\Fixtures\Projects\OwnedWrite;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsMachinery(ReadsProjectTarget::class)]
final class ReadsProjectTargetTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_command_reads_the_record_of_its_target_and_a_global_target_names_none(): void
    {
        $project = $this->journal->createProject('Orchard');
        $inProject = new OwnedWrite(ProjectOwner::forProject($project->id));
        $inGlobal = new OwnedWrite(ProjectOwner::global());

        $this->assertSame($project->id, $inProject->targetOf(ProjectTarget::class)->get()->getKey());
        $this->assertTrue($inGlobal->targetOf(ProjectTarget::class)->isEmpty());
    }
}
