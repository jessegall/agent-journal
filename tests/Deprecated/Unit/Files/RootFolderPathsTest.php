<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Files;

use App\Deprecated\Skills\Navigation\Exceptions\FileOutsideRootFolder;
use App\Deprecated\Skills\Navigation\Exceptions\FolderClosed;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\Exceptions\RootFolderUnavailable;
use App\Deprecated\Support\Files\RootFolderPathReader;
use Tests\Deprecated\TestCase;

/**
 * Each root folder resolves to one real folder when it is used, and an absolute path is placed in the open root folder holding
 * it, never in a private one.
 */
final class RootFolderPathsTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/place-roots-'.bin2hex(random_bytes(6));

        foreach (RootFolder::cases() as $rootFolder) {
            mkdir("{$this->folder}/{$rootFolder->value}", 0o700, true);
        }
    }

    protected function tearDown(): void
    {
        @unlink("{$this->folder}/blocker");

        foreach (RootFolder::cases() as $rootFolder) {
            rmdir("{$this->folder}/{$rootFolder->value}");
        }

        rmdir($this->folder);

        parent::tearDown();
    }

    public function test_each_configured_root_folder_resolves_to_its_real_folder(): void
    {
        foreach (RootFolder::cases() as $rootFolder) {
            config([$rootFolder->rootSetting() => "{$this->folder}/{$rootFolder->value}"]);
        }

        foreach (RootFolder::cases() as $rootFolder) {
            $expected = realpath("{$this->folder}/{$rootFolder->value}");
            $this->assertSame($expected, $this->roots()->root($rootFolder));
        }
    }

    public function test_a_missing_root_is_made_with_the_root_folder_mode(): void
    {
        config(['journal.accounts.root' => "{$this->folder}/made/accounts"]);

        $root = $this->roots()->root(RootFolder::Accounts);

        $this->assertSame(realpath("{$this->folder}/made/accounts"), $root);
        $this->assertSame(0o700, fileperms("{$this->folder}/made/accounts") & 0o777);

        rmdir("{$this->folder}/made/accounts");
        rmdir("{$this->folder}/made");
    }

    public function test_a_root_folder_whose_root_cannot_be_made_fails_only_when_it_is_used(): void
    {
        touch("{$this->folder}/blocker");
        config(['journal.accounts.root' => "{$this->folder}/blocker/accounts", 'filesystems.disks.process-output.root' => null]);

        $roots = $this->roots();

        $this->assertSame(realpath(base_path()), $roots->root(RootFolder::Project));
        $this->assertSame(RootFolder::Project, $roots->filePathOf(base_path('composer.json'))->rootFolder);
        $this->expectExceptionObject(RootFolderUnavailable::for(RootFolder::Accounts));

        $roots->root(RootFolder::Accounts);
    }

    public function test_a_root_folder_with_no_root_configured_is_unavailable(): void
    {
        config(['filesystems.disks.process-output.root' => null]);

        $this->expectExceptionObject(RootFolderUnavailable::for(RootFolder::ProcessOutput));

        $this->roots()->root(RootFolder::ProcessOutput);
    }

    public function test_an_absolute_project_path_is_placed_in_the_project(): void
    {
        $this->assertEquals(
            FilePath::in(RootFolder::Project, 'app/Deprecated/Support/Files/Dtos/FilePath.php'),
            $this->roots()->filePathOf(base_path('app/Http/../Support/Files/Dtos/FilePath.php')),
        );
        $this->assertEquals(
            FilePath::in(RootFolder::Project, 'notes-not-written-yet.md'),
            $this->roots()->filePathOf(base_path('notes-not-written-yet.md')),
        );
    }

    public function test_an_absolute_path_outside_every_root_folder_is_refused_naming_the_open_root_folders(): void
    {
        $this->expectExceptionObject(FileOutsideRootFolder::given());

        $this->roots()->filePathOf('/etc/hosts');
    }

    public function test_an_absolute_path_inside_a_private_root_folder_is_refused_as_closed(): void
    {
        config(['journal.accounts.root' => "{$this->folder}/accounts"]);

        $this->expectExceptionObject(FolderClosed::privateRootFolder(RootFolder::Accounts));

        $this->roots()->filePathOf("{$this->folder}/accounts/settings.json");
    }

    private function roots(): RootFolderPathReader
    {
        return $this->app->make(RootFolderPathReader::class);
    }
}
