<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\FailArtifactRelease\FailArtifactReleaseCommand;
use Domain\Artifacts\Enums\ReleaseFault;
use Domain\Artifacts\Enums\ReleaseState;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FailArtifactReleaseCommand::class)]
final class FailArtifactReleaseTest extends EngineTestCase
{
    use SharesByLink;

    private string $artifactId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $person = $this->actor();
        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($person);
        $this->lease();
    }

    public function test_a_copy_that_is_already_made_stays(): void
    {
        $release = $this->readyRelease($this->artifactId);

        $this->dispatch(new FailArtifactReleaseCommand($release->id, ReleaseFault::NotMade));

        $this->assertSame(ReleaseState::Ready, $release->refresh()->state);
    }
}
