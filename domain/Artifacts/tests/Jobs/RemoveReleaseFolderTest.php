<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use App\Models\User;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Support\ReleaseDisk;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveReleaseFolder::class)]
final class RemoveReleaseFolderTest extends EngineTestCase
{
    use SharesByLink;

    private string $artifactId;

    private User $person;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $this->person = $this->actor();
        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($this->person);
    }

    public function test_it_removes_the_folder_and_succeeds_when_there_is_none(): void
    {
        $disk = Storage::disk('artifact-releases');

        $disk->put('01gone/1', 'screen');

        $job = new RemoveReleaseFolder('01gone');

        $job->handle($this->app->make(ReleaseDisk::class));
        $job->handle($this->app->make(ReleaseDisk::class));

        $disk->assertMissing('01gone');
    }
}
