<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use App\Models\User;
use Domain\Artifacts\Jobs\SweepArtifactFolders;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SweepArtifactFolders::class)]
final class SweepArtifactFoldersTest extends EngineTestCase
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

    public function test_it_removes_every_folder_no_copy_names_and_keeps_the_rest(): void
    {
        $this->lease();

        $kept = $this->readyRelease($this->artifactId);
        $disk = Storage::disk('artifact-releases');

        $disk->put("{$kept->id}/1", 'screen');

        foreach (range(1, 501) as $number) {
            $disk->put("01left{$number}/1", 'screen');
        }

        $this->app->call([new SweepArtifactFolders(), 'handle']);

        $disk->assertExists("{$kept->id}/1");
        $this->assertEqualsCanonicalizing([$kept->id, 'kept', 'staging'], $disk->directories());
    }

    public function test_it_removes_the_kept_files_of_every_artifact_that_is_gone(): void
    {
        $this->lease();
        $this->readyRelease($this->artifactId);

        $disk = Storage::disk('artifact-releases');

        foreach (range(1, 501) as $number) {
            $disk->put("kept/01gone{$number}/a.html", 'screen');
        }

        $this->app->call([new SweepArtifactFolders(), 'handle']);

        $this->assertSame(["kept/{$this->artifactId}"], $disk->directories('kept'));
        $this->assertCount(2, $disk->files("kept/{$this->artifactId}"));
    }
}
