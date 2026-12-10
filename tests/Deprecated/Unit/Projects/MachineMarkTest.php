<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Projects;

use App\Deprecated\Http\Projects\MachineMark;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Tests\Deprecated\TestCase;

/**
 * A folder's command first reads the updater's mark on the journal's machine: unmarked, it names no other machine;
 * marked, it compares the id in the installation folder with the journal's and names the machine when they differ.
 */
final class MachineMarkTest extends TestCase
{
    private const string ID_FILE = 'storage/framework/testing/machine-mark-test/machine-id';

    private const string ROOT_FILE = 'storage/framework/testing/machine-mark-test/root.txt';

    private const string MACHINE_ID = '0f3c5d1a9b2e7c4d8a6f1e0b3c9d2a7e';

    private FileService $files;

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = $this->app->make(FileService::class);

        foreach ([self::ID_FILE, self::ROOT_FILE] as $path) {
            $file = FilePath::in(RootFolder::Project, $path);

            if ($this->files->exists($file)) {
                $this->files->delete($file);
            }
        }
    }

    public function test_an_unmarked_journal_names_no_other_machine(): void
    {
        $this->assertSame(':;', $this->mark()->machineLine());
    }

    public function test_a_marked_journal_names_another_machine_by_the_id_in_its_installation_folder(): void
    {
        $this->files->write(FilePath::in(RootFolder::Project, self::ID_FILE), self::MACHINE_ID."\n");
        $this->files->write(FilePath::in(RootFolder::Project, self::ROOT_FILE), "/srv/journal\n");

        $line = $this->mark()->machineLine();

        $this->assertStringContainsString('/srv/journal/'.self::ID_FILE, $line);
        $this->assertStringContainsString(self::MACHINE_ID, $line);
        $this->assertStringContainsString('m=$(hostname', $line);
    }

    public function test_a_root_a_shell_line_cannot_hold_plainly_names_no_other_machine(): void
    {
        $this->files->write(FilePath::in(RootFolder::Project, self::ID_FILE), self::MACHINE_ID."\n");
        $this->files->write(FilePath::in(RootFolder::Project, self::ROOT_FILE), "/srv/my journal\n");

        $this->assertSame(':;', $this->mark()->machineLine());
    }

    private function mark(): MachineMark
    {
        return new MachineMark($this->files, self::ID_FILE, self::ROOT_FILE);
    }
}
