<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use App\Models\User;
use Domain\Artifacts\Jobs\SweepArtifactLinks;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Mockery;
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

    public function test_a_round_with_nothing_due_looks_at_no_folder(): void
    {
        $this->lease();
        $this->readyRelease($this->artifactId);

        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldNotReceive('path', 'directories');

        Storage::set('artifact-releases', $disk);

        $this->app->call([new SweepArtifactLinks(), 'handle']);
    }
}
