<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Files;

use App\Deprecated\Support\Files\Contracts\FileService as FilesContract;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\Exceptions\RootFolderUnavailable;
use App\Deprecated\Support\Files\FileService;
use App\Deprecated\Support\ProjectCode;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\TestCase;

/**
 * The application holds one FileService, shared by every class that asks for it; a test points a root folder at
 * a folder of its own, a root folder without a folder on the host fails only when it is used, and a socket left
 * behind is seen as a socket and removed.
 */
final class FilesServiceTest extends TestCase
{
    use UsesTemporaryRootFolders;

    public function test_the_application_holds_one_files_for_every_class_that_requests(): void
    {
        $files = $this->app->make(FilesContract::class);

        $this->assertInstanceOf(FileService::class, $files);
        $this->assertSame($files, $this->app->make(FilesContract::class));
    }

    public function test_code_reads_through_files_are_the_application_code_reads(): void
    {
        $pattern = FilePath::in(RootFolder::Project, 'app/Contracts/*.php');

        $this->assertSame(ProjectCode::current()->folder($pattern), $this->app->make(FilesContract::class)->codeFolder($pattern));
    }

    public function test_a_test_points_a_root_folder_at_its_folder_and_reads_there(): void
    {
        $folder = $this->useTemporaryFolderFor(RootFolder::SharingSecrets);
        file_put_contents("{$folder}/gateway-token", 'secret');
        $file = FilePath::in(RootFolder::SharingSecrets, 'gateway-token');

        foreach (range(1, 3) as $read) {
            $this->assertSame('secret', $this->app->make(FilesContract::class)->read($file));
        }

        $this->assertSame(3, $this->app->make(FilesContract::class)->readCount($file));
        $this->assertSame((string) realpath(config('journal.sharing.secrets_dir')), $folder);
    }

    public function test_a_socket_a_stopped_server_left_behind_is_seen_as_a_socket_and_removed(): void
    {
        $folder = $this->useTemporaryFolderFor(RootFolder::Temporary);
        $server = stream_socket_server("unix://{$folder}/control.sock");
        fclose($server);
        $socket = FilePath::in(RootFolder::Temporary, 'control.sock');
        $missing = FilePath::in(RootFolder::Temporary, 'missing.sock');
        $files = $this->app->make(FilesContract::class);

        $this->assertTrue($files->isSocket($socket));
        $this->assertFalse($files->exists($socket));
        $this->assertFalse($files->isSocket($missing));

        $files->delete($socket);

        $this->assertFileDoesNotExist("{$folder}/control.sock");
    }

    public function test_a_root_folder_without_a_root_fails_only_when_used_while_others_work(): void
    {
        $folder = $this->useTemporaryFolderFor(RootFolder::Temporary);
        file_put_contents("{$folder}/a.txt", 'a');
        file_put_contents("{$folder}/blocker", '');
        config(['filesystems.disks.process-output.root' => "{$folder}/blocker/skills"]);
        $files = $this->app->make(FilesContract::class);

        $this->assertSame('a', $files->read(FilePath::in(RootFolder::Temporary, 'a.txt')));
        $this->expectExceptionObject(RootFolderUnavailable::for(RootFolder::ProcessOutput));

        $files->read(FilePath::in(RootFolder::ProcessOutput, 'skill.md'));
    }

    public function test_credentials_cannot_be_written_without_a_temporary_root(): void
    {
        $root = RootFolder::IntegrationCredentials;
        config([$root->rootSetting() => null]);
        $file = FilePath::in($root, 'fixture-credential');
        $this->expectExceptionObject(RootFolderUnavailable::for($root));

        $this->app->make(FilesContract::class)->create($file, 'fixture');
    }
}
