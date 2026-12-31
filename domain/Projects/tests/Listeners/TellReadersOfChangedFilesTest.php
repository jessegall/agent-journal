<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Sessions\Events\FileChangesRecorded;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Jobs\TellReadersOfChanges;
use Domain\Projects\Listeners\TellReadersOfChangedFiles;
use Domain\Projects\Support\ListedPlaces;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What a change of files costs: nothing while nobody searched, else one job with the old and new paths.
 */
#[TestSubject(TellReadersOfChangedFiles::class)]
final class TellReadersOfChangedFilesTest extends EngineTestCase
{
    public function test_a_change_is_passed_on_only_after_somebody_searched(): void
    {
        Queue::fake([TellReadersOfChanges::class]);

        $this->change();

        Queue::assertNothingPushed();

        $this->app->make(ListedPlaces::class)->note(FilesPlace::ofProject('project-1'));
        $this->change();

        Queue::assertPushed(
            static fn (TellReadersOfChanges $job): bool => $job->actorId === 'agent-1'
                && $job->paths === ['new.ts', 'old.ts'],
        );
    }

    private function change(): void
    {
        $changes = new FileChangesRecorded(
            'run-1',
            'agent-1',
            'subject',
            'agent-1',
            paths: ['new.ts'],
            movedFromPaths: ['old.ts'],
        );

        $this->app->make(TellReadersOfChangedFiles::class)->handle($changes);
    }
}
