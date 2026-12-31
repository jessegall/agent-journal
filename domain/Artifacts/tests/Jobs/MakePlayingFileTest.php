<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use ArrayObject;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Events\ArtifactScreensRemade;
use Domain\Artifacts\Jobs\MakePlayingFile;
use Domain\Artifacts\Models\ArtifactPlaying;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Support\ScreenBytesCheck;
use Domain\Artifacts\Tests\Support\PlaysArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MakePlayingFile::class)]
final class MakePlayingFileTest extends EngineTestCase
{
    use PlaysArtifacts;
    use SeedsAccounts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_one_closed_container_writes_all_screens_into_one_checked_file(): void
    {
        [$user, $id] = $this->playableDesign();
        $before = count($this->containers);
        $raised = new ArrayObject();

        Event::listen(ArtifactScreensRemade::class, static fn (object $seen) => $raised->append($seen));

        $this->askToPlay($user, $id);

        $playing = ArtifactPlaying::query()->sole();
        $file = $this->app->make(ArtifactDisk::class)->read($playing->file_digest->get());
        $start = $this->containers[$before]->start;

        $this->assertCount($before + 1, $this->containers);
        $this->assertTrue($start->isOffline);
        $this->assertTrue($start->isIsolated);
        $this->assertSame(ScreenState::Shown, $playing->state);
        $this->assertStringContainsString('data-journal-screen="home"', $file);
        $this->assertStringContainsString('data-journal-screen="done"', $file);
        $this->assertTrue($this->app->make(ScreenBytesCheck::class)->passesPlaying($file));
        $this->assertCount(1, $raised);
    }

    public function test_a_file_the_container_should_not_have_written_is_not_kept(): void
    {
        [$user, $id] = $this->playableDesign();

        $this->spoil = static function (string $out): void {
            $file = str_replace('<h1>', '<iframe></iframe><h1>', File::get($out.'/1.html'));

            File::put($out.'/1.html', $file);

            File::put($out.'/1.json', json_encode([
                'length' => strlen($file),
                'digest' => hash('sha256', $file),
            ]));
        };

        $this->askToPlay($user, $id);

        $playing = ArtifactPlaying::query()->sole();

        $this->assertSame(ScreenState::NotShown, $playing->state);
        $this->assertTrue($playing->file_digest->isEmpty());
    }
}
