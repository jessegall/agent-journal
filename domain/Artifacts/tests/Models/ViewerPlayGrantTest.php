<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Models;

use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Commands\PreviewArtifactRelease\PreviewArtifactReleaseCommand;
use Domain\Artifacts\Commands\SwitchVisitorPlay\SwitchVisitorPlayCommand;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Tests\Support\SeedsVisitorComments;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Artifacts/database/migrations/2028_02_07_100200_let_the_viewer_give_the_playing_file.php')]
final class ViewerPlayGrantTest extends EngineTestCase
{
    use SeedsVisitorComments;

    private const string KEY = 'preview key';

    private string $artifactId;

    private ArtifactRelease $release;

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

        $this->artifactId = $this->playableArtifact();
        $this->release = $this->readyRelease($this->artifactId);

        $this->runViewerBuild('fixture');
    }

    public function test_the_maker_reads_the_playing_file_of_the_preview_and_the_copy_notes_it(): void
    {
        $this->assertSame([], $this->previewFile());

        $this->preview();

        $this->assertSame($this->release->play_digest->get(), $this->previewFile()[0]->digest);
        $this->assertTrue($this->noted());
        $this->assertTrue(ArtifactRelease::query()->findOrFail($this->release->id)->previewed_at !== null);

        $this->letThePreviewRunOut();

        $this->assertSame([], $this->previewFile());
    }

    public function test_visitors_get_the_playing_file_only_while_the_link_plays_it(): void
    {
        $this->preview();
        $this->noted();

        $issue = $this->approval($this->release, plays: true);

        $this->dispatch(new IssueArtifactLinkCommand($this->artifactId, $issue));
        $this->runViewerBuild('fixture');

        $this->assertSame($this->release->play_digest->get(), $this->visitorFile()[0]->digest);
        $this->assertTrue($this->offersPlay());

        $this->dispatch(new SwitchVisitorPlayCommand($this->artifactId, false, 1));

        $this->assertSame([], $this->visitorFile());
        $this->assertFalse($this->offersPlay());
    }

    public function test_a_playing_file_of_a_writer_that_was_repaired_plays_no_more_while_the_pictures_stay(): void
    {
        $this->preview();
        $this->noted();

        $this->dispatch(new IssueArtifactLinkCommand($this->artifactId, $this->approval($this->release, plays: true)));
        $this->runViewerBuild('fixture');
        $this->writtenByAnOlderWriter();

        $this->assertSame([], $this->visitorFile());
        $this->assertFalse($this->offersPlay());
    }

    /**
     * Has the ten minutes of the preview be over, which the database reads by its own clock.
     */
    #[WritesRecords('A preview key whose ten minutes are over')]
    private function letThePreviewRunOut(): void
    {
        ArtifactRelease::query()->whereKey($this->release->id)->update(['preview_ends_at' => now()->subMinute()]);
    }

    /**
     * Gives the copy the key of its maker's preview.
     */
    private function preview(): void
    {
        $this->dispatch(new PreviewArtifactReleaseCommand(
            $this->artifactId,
            $this->release->id,
            hash('sha256', self::KEY),
        ));
    }

    /**
     * What the viewer reads of the playing file for the preview key.
     *
     * @return list<object>
     */
    private function previewFile(): array
    {
        return $this->asViewer('SELECT * FROM artifact_viewer.read_play_preview(?, ?, ?, ?, ?)', [
            hash('sha256', self::KEY),
            self::ORIGIN,
            'direct',
            $this->release->id,
            'fixture',
        ]);
    }

    /**
     * Whether the viewer noted the preview.
     */
    private function noted(): bool
    {
        return $this->asViewer('SELECT artifact_viewer.note_preview(?, ?, ?, ?, ?) AS noted', [
            hash('sha256', self::KEY),
            self::ORIGIN,
            'direct',
            $this->release->id,
            'fixture',
        ])[0]->noted;
    }

    /**
     * What the viewer reads of the playing file for a visitor of the link.
     *
     * @return list<object>
     */
    private function visitorFile(): array
    {
        return $this->asViewer('SELECT * FROM artifact_viewer.read_play(?, ?, ?, ?, ?, ?)', [
            hash('sha256', 'first secret'),
            self::ORIGIN,
            'direct',
            $this->release->id,
            $this->linkOf($this->artifactId)->generation,
            'fixture',
        ]);
    }

    /**
     * Whether the link says to its visitor that it plays; its pictures are there either way.
     */
    private function offersPlay(): bool
    {
        $shown = $this->asViewer('SELECT * FROM artifact_viewer.read_screen(?, ?, ?, 1, NULL, NULL, ?, NULL)', [
            hash('sha256', 'first secret'),
            self::ORIGIN,
            'direct',
            'fixture',
        ]);

        return json_decode($shown[0]->display)->plays;
    }

    /**
     * Has the copy look as one written before a repair of the writer of playing files.
     */
    #[WritesRecords('A copy made by an older writer of playing files')]
    private function writtenByAnOlderWriter(): void
    {
        ArtifactRelease::query()->whereKey($this->release->id)->update(['safe_play_number' => 0]);
    }
}
