<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Files;

use App\Agents\Exceptions\FileUnwritable;
use App\Deprecated\Processes\Exceptions\ExistingFileRefusal;
use App\Deprecated\Skills\Navigation\Exceptions\FolderClosed;
use App\Deprecated\Skills\Navigation\Exceptions\LinkLeavesRootFolder;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\TestCase;

/**
 * The funnel writes whole files atomically with their mode from the start, creates only where nothing is, appends
 * under a lock, makes missing folders with the root folder's mode, and refuses closed folders and links out of the root folder.
 */
final class LocalFilesWriteTest extends TestCase
{
    use UsesTemporaryRootFolders;

    private const string APPENDED_LOG = "one\ntwo\n";

    private string $project;

    private string $secrets;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = $this->useTemporaryFolderFor(RootFolder::Project);
        $this->secrets = $this->useTemporaryFolderFor(RootFolder::SharingSecrets);
        mkdir("{$this->project}/vendor");
        CarbonImmutable::setTestNow(CarbonImmutable::now()->addMinute());
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_a_whole_file_write_replaces_the_file_and_leaves_no_temporary_file(): void
    {
        file_put_contents("{$this->project}/manifest.json", 'old');
        $entries = scandir($this->project);

        $this->files()->write($this->path('manifest.json'), 'new');

        $this->assertSame('new', file_get_contents("{$this->project}/manifest.json"));
        $this->assertSame($entries, scandir($this->project));
        $this->assertSame(0o644, fileperms("{$this->project}/manifest.json") & 0o777);
    }

    public function test_a_read_after_a_write_sees_the_write(): void
    {
        file_put_contents("{$this->project}/manifest.json", '{"a": 1}');
        $this->assertSame(['a' => 1], $this->files()->readJson($this->path('manifest.json')));

        $this->files()->write($this->path('manifest.json'), '{"a": 2}');

        $this->assertSame(['a' => 2], $this->files()->readJson($this->path('manifest.json')));
    }

    public function test_a_secret_is_written_readable_by_its_owner_only(): void
    {
        $this->files()->write(FilePath::in(RootFolder::SharingSecrets, 'gateway-token'), 'secret', Permission::OwnerOnly);

        $this->assertSame(0o600, fileperms("{$this->secrets}/gateway-token") & 0o777);
    }

    public function test_a_create_only_write_refuses_an_existing_file_and_leaves_it(): void
    {
        $this->files()->create($this->path('chunk'), 'first');

        try {
            $this->files()->create($this->path('chunk'), 'second');
            $this->fail('An existing file was overwritten.');
        } catch (ExistingFileRefusal $refusal) {
            $this->assertEquals(ExistingFileRefusal::at($this->path('chunk')->label()), $refusal);
        }

        $this->assertSame('first', file_get_contents("{$this->project}/chunk"));
    }

    public function test_lines_are_appended_in_turn(): void
    {
        $this->files()->append($this->path('log/bypass.log'), "one\n");
        $this->files()->append($this->path('log/bypass.log'), "two\n");

        $this->assertSame(self::APPENDED_LOG, file_get_contents("{$this->project}/log/bypass.log"));
    }

    public function test_missing_folders_are_made_with_the_root_folder_mode(): void
    {
        $this->files()->write(FilePath::in(RootFolder::SharingSecrets, 'tunnels/ngrok/token'), 'x', Permission::OwnerOnly);
        $this->files()->makeFolder($this->path('public/build'), Permission::Shared);

        $this->assertSame(0o700, fileperms("{$this->secrets}/tunnels") & 0o777);
        $this->assertSame(0o755, fileperms("{$this->project}/public/build") & 0o777);
    }

    public function test_a_private_folder_is_its_owner_s_and_the_folders_made_above_it_can_be_passed_through(): void
    {
        $folder = FilePath::in(RootFolder::SharingSecrets, 'sign-ins/attempt-1/config');
        $this->files()->makeFolder($folder, Permission::OwnerOnly);

        $this->assertSame(0o700, fileperms("{$this->secrets}/sign-ins/attempt-1/config") & 0o777);
        $this->assertSame(0o711, fileperms("{$this->secrets}/sign-ins/attempt-1") & 0o777);
        $this->assertSame(0o711, fileperms("{$this->secrets}/sign-ins") & 0o777);
    }

    public function test_a_write_into_a_closed_folder_is_refused_and_nothing_is_made(): void
    {
        $this->assertThrows(fn () => $this->files()->write($this->path('vendor/x.php'), 'x'), FolderClosed::class);

        $this->assertFileDoesNotExist("{$this->project}/vendor/x.php");
    }

    public function test_a_write_through_a_folder_linking_out_of_the_root_folder_is_refused_before_any_byte(): void
    {
        $outside = sys_get_temp_dir().'/outside-'.bin2hex(random_bytes(6));
        mkdir($outside);
        symlink($outside, "{$this->project}/out");

        try {
            $this->assertThrows(fn () => $this->files()->write($this->path('out/x'), 'x'), LinkLeavesRootFolder::class);
            $this->assertSame([], array_values(array_diff(scandir($outside) ?: [], ['.', '..'])));
        } finally {
            rmdir($outside);
        }
    }

    public function test_a_failed_write_leaves_the_old_file_and_no_temporary_file(): void
    {
        if (posix_geteuid() === 0) {
            $this->markTestSkipped('The root user writes into a folder of mode 0500.');
        }

        mkdir("{$this->project}/locked");
        file_put_contents("{$this->project}/locked/a.txt", 'old');
        chmod("{$this->project}/locked", 0o500);

        try {
            $this->assertThrows(fn () => $this->files()->write($this->path('locked/a.txt'), 'new'), FileUnwritable::class);
            $this->assertSame('old', file_get_contents("{$this->project}/locked/a.txt"));
            $this->assertSame(['a.txt'], array_values(array_diff(scandir("{$this->project}/locked") ?: [], ['.', '..'])));
        } finally {
            chmod("{$this->project}/locked", 0o700);
        }
    }

    private function files(): FileService
    {
        return $this->app->make(FileService::class);
    }

    private function path(string $relative): FilePath
    {
        return FilePath::in(RootFolder::Project, $relative);
    }
}
