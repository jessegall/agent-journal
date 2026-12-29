<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\FinishArtifactRelease\FinishArtifactReleaseCommand;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishArtifactReleaseCommand::class)]
final class FinishArtifactReleaseTest extends EngineTestCase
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

    public function test_files_of_a_copy_that_was_given_up_meanwhile_are_removed(): void
    {
        Queue::fake([RemoveReleaseFolder::class]);

        $this->dispatch(new FinishArtifactReleaseCommand('01hzzzzzzzzzzzzzzzzzzzzzzz', []));

        Queue::assertPushed(RemoveReleaseFolder::class);
        $this->assertDatabaseCount('artifact_release_screens', 0);
    }
}
