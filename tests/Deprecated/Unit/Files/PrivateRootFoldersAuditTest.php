<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Files;

use App\Deprecated\Skills\Navigation\Exceptions\FolderClosed;
use App\Deprecated\Skills\Navigation\Exceptions\LinkLeavesRootFolder;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\Depth;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Dtos\FolderEntry;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\Exceptions\FileMissing;
use RuntimeException;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\TestCase;

/**
 * Nothing of a private root folder leaks: a project listing never names an account file or a sealed integration credential,
 * a refusal in a private root folder names its root folder and relative path only, and a path handed in from outside never
 * reaches an account.
 */
final class PrivateRootFoldersAuditTest extends TestCase
{
    use UsesTemporaryRootFolders;

    private string $project;

    private string $accounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = $this->useTemporaryFolderFor(RootFolder::Project);
        $this->accounts = "{$this->project}/storage/app/private/accounts";
        mkdir("{$this->accounts}/a", 0o700, true);
        file_put_contents("{$this->accounts}/a/.credentials.json", '{"secret": true}');
        file_put_contents("{$this->project}/storage/app/kept.txt", 'x');
        config(['journal.accounts.root' => $this->accounts]);
    }

    public function test_a_project_listing_never_names_an_account_file(): void
    {
        $paths = array_map(
            fn (FolderEntry $entry) => $entry->path->relative,
            $this->files()->list(FilePath::in(RootFolder::Project, 'storage'), Depth::levels(6))->entries,
        );

        $this->assertContains('storage/app/kept.txt', $paths);
        $this->assertSame([], array_values(array_filter($paths, fn (string $path) => str_contains($path, 'private'))));
    }

    public function test_a_refusal_in_a_private_root_folder_names_root_folder_and_relative_path_only(): void
    {
        $outside = sys_get_temp_dir().'/audit-outside-'.bin2hex(random_bytes(6));
        file_put_contents($outside, 'target');
        symlink($outside, "{$this->accounts}/a/link.json");

        try {
            foreach ([
                [FileMissing::class, FilePath::in(RootFolder::Accounts, 'a/none.json')],
                [LinkLeavesRootFolder::class, FilePath::in(RootFolder::Accounts, 'a/link.json')],
            ] as [$refusal, $file]) {
                $failure = $this->failureOf(fn () => $this->files()->read($file));

                $this->assertInstanceOf($refusal, $failure);
                $this->assertStringContainsString($file->label(), $failure->getMessage());

                foreach ([$failure->getMessage(), $failure->getTraceAsString()] as $text) {
                    $this->assertStringNotContainsString($this->accounts, $text);
                    $this->assertStringNotContainsString($outside, $text);
                }
            }
        } finally {
            unlink($outside);
        }
    }

    public function test_a_path_handed_in_from_outside_never_reaches_an_account(): void
    {
        $this->expectExceptionObject(FolderClosed::privateRootFolder(RootFolder::Accounts));

        $this->files()->filePathOf("{$this->project}/storage/app/private/accounts/a/.credentials.json");
    }

    private function failureOf(callable $work): RuntimeException
    {
        try {
            $work();
        } catch (RuntimeException $failure) {
            return $failure;
        }

        $this->fail('No refusal was thrown.');
    }

    private function files(): FileService
    {
        return $this->app->make(FileService::class);
    }
}
