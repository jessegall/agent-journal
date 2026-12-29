<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Artifacts\Commands\ReserveImportedFiles\ReserveImportedFilesCommand;
use Domain\Artifacts\Dto\HeldUpload;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Jobs\SweepArtifactFiles;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReserveImportedFilesCommand::class)]
final class ReserveImportedFilesTest extends EngineTestCase
{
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

    public function test_room_taken_for_a_system_that_is_never_made_goes_within_the_hour(): void
    {
        $this->actor();

        $ids = $this->dispatch(new ReserveImportedFilesCommand([$this->held('- One.')]));

        $this->assertCount(1, $ids);
        $this->assertSame(6, ArtifactFile::bytesKept());

        $this->travel(61)->minutes();
        $this->app->call([new SweepArtifactFiles(), 'handle']);

        $this->assertSame(0, ArtifactFile::query()->count());
    }

    public function test_files_beyond_the_room_are_refused_and_take_none(): void
    {
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(ArtifactFile::ROOM_SETTING, 1));

        try {
            $this->dispatch(new ReserveImportedFilesCommand([$this->held(str_repeat('a', 2 * 1024 * 1024))]));

            $this->fail('The room was taken.');
        } catch (ArtifactRefused) {
            $this->assertSame(0, ArtifactFile::query()->count());
        }
    }

    /**
     * A file held out of a zip.
     */
    private function held(string $content): HeldUpload
    {
        $source = tmpfile();

        fwrite($source, $content);
        rewind($source);

        $held = $this->app->make(ArtifactDisk::class)->holdOfZip($source, strlen($content), 'README.md');

        fclose($source);

        return new HeldUpload('README.md', ArtifactFileType::Rules, $held);
    }
}
