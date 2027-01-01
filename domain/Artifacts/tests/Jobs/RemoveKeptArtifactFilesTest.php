<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use Domain\Artifacts\Jobs\RemoveKeptArtifactFiles;
use Domain\Artifacts\Support\ReleaseDisk;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveKeptArtifactFiles::class)]
final class RemoveKeptArtifactFilesTest extends EngineTestCase
{
    public function test_it_removes_the_kept_files_of_that_artifact_alone(): void
    {
        $disk = Storage::fake('artifact-releases');

        $disk->put('kept/01gone/a.html', 'screen');
        $disk->put('kept/01here/a.html', 'screen');

        $job = new RemoveKeptArtifactFiles('01gone');

        $job->handle($this->app->make(ReleaseDisk::class));
        $job->handle($this->app->make(ReleaseDisk::class));

        $disk->assertMissing('kept/01gone');
        $disk->assertExists('kept/01here/a.html');
    }
}
