<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Dto\ReleaseFile;
use Domain\Toolkits\Exceptions\ReleaseFileRefused;
use Domain\Toolkits\Images\ReleaseFileDownloader;
use Domain\Toolkits\Tests\Support\ServedArchive;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;
use PharData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesTemporaryFolders;

#[TestSubject(ReleaseFileDownloader::class)]
final class ReleaseFileDownloaderTest extends EngineTestCase
{
    use LeavesTemporaryFolders;

    private const string PROGRAM = "#!/bin/sh\necho demo\n";

    private Filesystem $files;

    private string $folder;

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem();
        $this->folder = storage_path('framework/testing/toolkits-'.Str::ulid());

        $this->files->ensureDirectoryExists("{$this->folder}/build");

        $archive = new PharData("{$this->folder}/demo.tar");

        $archive->addFromString('demo-1.0/demo', self::PROGRAM);

        $archive->compress(\Phar::GZ);
    }

    /**
     * @return void
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_a_download_that_was_cut_off_goes_after_an_hour(): void
    {
        $this->assertLeftFoldersGo(storage_path('app/private/toolkits/downloads'), 3_600);
    }

    public function test_the_file_a_step_takes_lands_in_the_build_folder_as_a_program(): void
    {
        $this->fetch('demo', new Some('demo-1.0/demo'), new Some(hash('sha256', self::PROGRAM)));

        $this->assertSame(self::PROGRAM, $this->files->get("{$this->folder}/build/demo"));
        $this->assertSame('0755', $this->files->chmod("{$this->folder}/build/demo"));
    }

    public function test_a_file_with_bytes_unlike_the_reviewed_ones_is_refused_and_not_stored(): void
    {
        $this->assertThrows(
            fn () => $this->fetch('demo', new Some('demo-1.0/demo'), new Some(str_repeat('0', 64))),
            ReleaseFileRefused::class,
        );

        $this->assertFalse($this->files->exists("{$this->folder}/build/demo"));
    }

    public function test_a_whole_download_is_left_packed_for_docker(): void
    {
        $this->fetch('demo.tar.gz');

        $this->assertFileEquals("{$this->folder}/demo.tar.gz", "{$this->folder}/build/demo.tar.gz");
    }

    /**
     * Fetches a release file of the served archive into the build folder.
     *
     * @param  string  $target
     * @param  Option<string>  $member
     * @param  Option<string>  $memberSha256
     * @return void
     */
    private function fetch(string $target, Option $member = new None(), Option $memberSha256 = new None()): void
    {
        $file = new ReleaseFile(
            platform: 'linux/arm64',
            url: 'https://example.test/demo.tar.gz',
            sha256: str_repeat('a', 64),
            target: $target,
            member: $member,
            memberSha256: $memberSha256,
        );

        $this->app->instance(LockedFileSource::class, new ServedArchive($this->files, "{$this->folder}/demo.tar.gz"));

        $this->app->make(ReleaseFileDownloader::class)->fetch($file, "{$this->folder}/build");
    }
}
