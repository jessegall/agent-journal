<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Files;

use App\Deprecated\Skills\Navigation\Exceptions\FolderClosed;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\TestCase;

/**
 * A file the user names on the command line is read through its root folder, read as named outside every root folder, and
 * refused inside a private root folder, so a --file argument can never file a secret (story 95).
 */
final class ReadNamedTest extends TestCase
{
    use UsesTemporaryRootFolders;

    private string $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = $this->useTemporaryFolderFor(RootFolder::Project);
        mkdir("{$this->project}/storage/app/private/accounts/a", 0o700, true);
        file_put_contents("{$this->project}/storage/app/private/accounts/a/.credentials.json", '{"secret": true}');
        file_put_contents("{$this->project}/notes.md", 'notes');
        config([
            'journal.accounts.root' => "{$this->project}/storage/app/private/accounts",
            'journal.files.root_folders.temporary' => "{$this->project}/storage",
        ]);
    }

    public function test_a_file_in_an_open_root_folder_is_read_and_a_bounded_read_stops_at_its_limit(): void
    {
        $this->assertSame('notes', $this->files()->readNamedAtMost("{$this->project}/notes.md", 10));
        $this->assertSame('no', $this->files()->readNamedAtMost("{$this->project}/notes.md", 2));
    }

    public function test_a_file_outside_every_root_folder_is_read_as_named(): void
    {
        $outside = sys_get_temp_dir().'/named-outside-'.bin2hex(random_bytes(6));
        file_put_contents($outside, 'mine');

        try {
            $this->assertSame('mine', $this->files()->readNamedAtMost($outside, 10));
        } finally {
            unlink($outside);
        }
    }

    public function test_a_file_in_a_private_root_folder_is_refused(): void
    {
        $this->expectExceptionObject(FolderClosed::privateRootFolder(RootFolder::Accounts));

        $this->files()->readNamedAtMost("{$this->project}/storage/app/private/accounts/a/.credentials.json", 10);
    }

    private function files(): FileService
    {
        return $this->app->make(FileService::class);
    }
}
