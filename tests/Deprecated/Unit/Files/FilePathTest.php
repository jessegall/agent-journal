<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Files;

use App\Deprecated\Skills\Navigation\Exceptions\FilePathInvalid;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A file path stays inside its root folder: it refuses a climb, a root path and a NUL byte, and equal paths are equal.
 */
final class FilePathTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function climbingPaths(): iterable
    {
        yield 'a parent folder' => ['../x'];
        yield 'a parent folder that lands back inside' => ['app/../app/x'];
        yield 'the root' => ['/x'];
    }

    #[DataProvider('climbingPaths')]
    public function test_a_path_that_escapes_its_root_folder_is_refused_by_name(string $relative): void
    {
        $this->expectExceptionObject(FilePathInvalid::escapesItsRoot($relative));

        FilePath::in(RootFolder::Project, $relative);
    }

    public function test_a_path_with_a_nul_byte_is_refused_by_name(): void
    {
        $this->expectExceptionObject(FilePathInvalid::nulByte());

        FilePath::in(RootFolder::Project, "notes.md\0.php");
    }

    public function test_paths_naming_the_same_file_are_equal_and_a_child_lies_below_its_folder(): void
    {
        $this->assertEquals(FilePath::in(RootFolder::Project, 'app/Files'), FilePath::in(RootFolder::Project, './app//Files/'));
        $this->assertNotEquals(FilePath::in(RootFolder::Project, 'app'), FilePath::in(RootFolder::Temporary, 'app'));
        $this->assertEquals(FilePath::in(RootFolder::Project, 'app/Files'), FilePath::in(RootFolder::Project, 'app')->child('Files'));
        $this->assertSame('app', FilePath::in(RootFolder::Project, '')->child('app')->relative);
    }

    public function test_a_child_name_that_escapes_is_refused(): void
    {
        $this->expectException(FilePathInvalid::class);

        FilePath::in(RootFolder::Project, 'app')->child('..');
    }

    public function test_a_child_name_from_the_root_is_refused(): void
    {
        $this->expectExceptionObject(FilePathInvalid::escapesItsRoot('/etc/passwd'));

        FilePath::in(RootFolder::Project, 'app')->child('/etc/passwd');
    }

    public function test_a_root_folder_holding_secrets_says_it_is_private(): void
    {
        $this->assertTrue(RootFolder::Accounts->isPrivate());
        $this->assertFalse(RootFolder::Project->isPrivate());
        $this->assertSame(0o700, RootFolder::SharingSecrets->folderMode());
        $this->assertSame(0o755, RootFolder::Temporary->folderMode());
        $this->assertSame(
            [RootFolder::Project, RootFolder::SessionSkills, RootFolder::DriverStdio, RootFolder::Temporary, RootFolder::ProcessOutput, RootFolder::Uploads],
            RootFolder::notPrivate(),
        );
    }
}
