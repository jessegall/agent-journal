<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Commands\PreviewArtifactRelease\PreviewArtifactReleaseCommand;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PreviewArtifactReleaseCommand::class)]
final class PreviewArtifactReleaseTest extends EngineTestCase
{
    use SharesByLink;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $this->signIn($this->actor());
        $this->lease();
    }

    public function test_its_maker_gets_a_key_for_ten_minutes(): void
    {
        $this->freezeTime();

        $release = $this->readyRelease($this->playableArtifact());

        $this->preview($release);

        $kept = ArtifactRelease::query()->findOrFail($release->id);

        $this->assertSame(str_repeat('b', 64), $kept->preview_digest->get());
        $this->assertEquals(now()->addMinutes(10)->startOfSecond(), $kept->preview_ends_at->startOfSecond());
        $this->assertNull($kept->previewed_at);
    }

    public function test_somebody_else_previews_a_linked_copy_and_what_its_maker_saw_no_longer_counts(): void
    {
        $maker = $this->actor();
        $this->signIn($maker);
        $artifactId = $this->playableArtifact();
        $release = $this->readyRelease($artifactId);
        $this->previewed($release);
        $this->dispatch(new IssueArtifactLinkCommand($artifactId, $this->approval($release)));

        $other = $this->newActor();
        $this->signIn($other);
        $this->preview($release);

        $kept = ArtifactRelease::query()->findOrFail($release->id);

        $this->assertNull($kept->previewed_at);
        $this->assertFalse($kept->isPreviewedBy($maker));
    }

    public function test_only_its_maker_previews_a_copy_no_link_shows(): void
    {
        $release = $this->readyRelease($this->playableArtifact());

        $this->signIn($this->newActor());

        $this->assertThrows(fn () => $this->preview($release), LinkRefused::class);

        $this->current()->actAs($this->agentActor());

        $this->assertThrows(fn () => $this->preview($release), LinkRefused::class);
    }

    public function test_a_copy_with_nothing_to_play_has_no_preview(): void
    {
        [, $artifactId] = $this->publishedScreen();

        $release = $this->readyRelease($artifactId);

        $this->assertThrows(fn () => $this->preview($release), LinkRefused::class);
    }

    /**
     * Asks for a preview of the copy.
     */
    private function preview(ArtifactRelease $release): void
    {
        $this->dispatch(new PreviewArtifactReleaseCommand($release->artifact_id, $release->id, str_repeat('b', 64)));
    }
}
