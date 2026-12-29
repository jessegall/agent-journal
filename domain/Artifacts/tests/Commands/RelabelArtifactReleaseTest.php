<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\RelabelArtifactRelease\RelabelArtifactReleaseCommand;
use Domain\Artifacts\Data\ReleaseLabelsData;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\ArtifactReleaseScreen;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RelabelArtifactReleaseCommand::class)]
final class RelabelArtifactReleaseTest extends EngineTestCase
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

    public function test_new_words_change_what_is_approved(): void
    {
        $release = $this->readyRelease($this->artifactId);
        $seal = $release->manifest_hash->get();

        $this->relabel($release->id, 'Payments', ['First']);

        $release->refresh();

        $this->assertSame('Payments', $release->title);
        $this->assertSame('First', ArtifactReleaseScreen::screensOf($release->id)[0]->caption);
        $this->assertNotSame($seal, $release->manifest_hash->get());
    }

    #[TestWith(["Pay\u{200B}ments"])]
    #[TestWith(["Pay\u{202E}ments"])]
    #[TestWith(["Pay\nments"])]
    #[TestWith(['aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa'])]
    public function test_words_that_cannot_go_out_as_they_are_are_refused(string $words): void
    {
        $release = $this->readyRelease($this->artifactId);

        $this->assertThrows(fn () => $this->relabel($release->id, $words, ['First']), LinkRefused::class);
        $this->assertThrows(fn () => $this->relabel($release->id, 'Payments', [$words]), LinkRefused::class);
    }

    public function test_only_the_reviewer_relabels_their_own_review(): void
    {
        $release = $this->readyRelease($this->artifactId);

        $this->signIn($this->newActor());

        $this->assertThrows(fn () => $this->relabel($release->id, 'Payments', ['First']), LinkRefused::class);
    }

    /**
     * @param  string  $releaseId
     * @param  string  $title
     * @param  list<string>  $captions
     * @return void
     */
    private function relabel(string $releaseId, string $title, array $captions): void
    {
        $labels = ReleaseLabelsData::from([
            'title' => $title,
            'captions' => $captions,
        ]);

        $this->dispatch(new RelabelArtifactReleaseCommand($this->artifactId, $releaseId, $labels));
    }
}
