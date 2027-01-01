<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use App\Models\User;
use Domain\Artifacts\Jobs\SweepArtifactLinks;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SweepArtifactLinks::class)]
final class SweepArtifactLinksTest extends EngineTestCase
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

    public function test_it_removes_the_folders_no_copy_names(): void
    {
        $this->lease();

        $kept = $this->readyRelease($this->artifactId);
        $disk = Storage::disk('artifact-releases');

        $disk->put("{$kept->id}/1", 'screen');
        $disk->put('01leftbehind/1', 'screen');

        $this->app->call([new SweepArtifactLinks(), 'handle']);

        $disk->assertExists("{$kept->id}/1");
        $disk->assertMissing('01leftbehind');
    }

    public function test_it_removes_the_kept_files_of_an_artifact_that_is_gone(): void
    {
        $this->lease();
        $this->readyRelease($this->artifactId);

        $disk = Storage::disk('artifact-releases');

        $disk->put('kept/01gone/a.html', 'screen');

        $this->app->call([new SweepArtifactLinks(), 'handle']);

        $disk->assertMissing('kept/01gone');
        $this->assertCount(2, $disk->files("kept/{$this->artifactId}"));
    }
}
