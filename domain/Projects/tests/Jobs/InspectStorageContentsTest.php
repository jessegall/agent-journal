<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Projects\Events\ProjectStorageContentsRead;
use Domain\Projects\Jobs\InspectStorageContents;
use Domain\Projects\Support\RecordedContents;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InspectStorageContents::class)]
final class InspectStorageContentsTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_it_records_what_a_copy_holds_and_announces_it_and_keeps_a_failed_read(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);

        $docker->output = "new 12 notes.txt\nfingerprint of-the-notes";

        Event::fake([ProjectStorageContentsRead::class]);

        $this->app->call(new InspectStorageContents($project->id, $copy->id)->handle(...));

        $found = $this->app->make(RecordedContents::class)->contentsOf($copy);

        $this->assertSame('notes.txt', $found->entries[0]->name);

        Event::assertDispatched(ProjectStorageContentsRead::class);

        $docker->exitCode = 1;

        $this->app->call(new InspectStorageContents($project->id, $copy->id)->handle(...));

        $record = $this->app->make(RecordedContents::class)->find($copy)->get();

        $this->assertTrue($record->contents->isEmpty());
    }
}
