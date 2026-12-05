<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\TestCase;

/**
 * The updater's export step (.docker/updater/write-project-exports.sh) run for real: each listed project folder,
 * a path with spaces too, becomes an exact bind into the agent daemon that never creates its source, and a missing,
 * linked, nested or machine folder, or one holding another mounted filesystem, fails the step with no override written.
 */
#[OverTheWire]
final class ProjectExportsTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = (string) tempnam(sys_get_temp_dir(), 'project-exports');
        File::delete($this->folder);
        File::ensureDirectoryExists("{$this->folder}/bin");
        File::put("{$this->folder}/bin/mount", "#!/bin/sh\ncat \"{$this->folder}/mounts\" 2>/dev/null || true\n");
        chmod("{$this->folder}/bin/mount", 0755);
        $this->folder = (string) realpath($this->folder);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_each_export_becomes_an_exact_bind_into_the_daemon(): void
    {
        $orchard = $this->project('orchard');
        $books = $this->project('my books');

        $run = $this->write("orchard {$orchard}\n# kept aside\n\nbooks {$books}\n");

        $this->assertSame(0, $run->getExitCode(), $run->getErrorOutput());
        $this->assertSame(
            [
                [$orchard, '/srv/journal/project-exports/orchard', false, 'private'],
                [$books, '/srv/journal/project-exports/books', false, 'private'],
            ],
            array_map(
                fn (array $bind) => [
                    $bind['source'],
                    $bind['target'],
                    $bind['bind']['create_host_path'],
                    $bind['bind']['propagation'],
                ],
                Yaml::parseFile($this->override())['services']['agent-docker']['volumes'],
            ),
        );
    }

    public function test_an_empty_list_binds_nothing(): void
    {
        $run = $this->write("# nothing exported yet\n");

        $this->assertSame(0, $run->getExitCode(), $run->getErrorOutput());
        $this->assertSame([], Yaml::parseFile($this->override())['services']);
    }

    public function test_a_missing_folder_is_refused_and_gets_no_substitute(): void
    {
        $this->assertRefused("gone {$this->folder}/gone\n", 'missing');
        $this->assertDirectoryDoesNotExist("{$this->folder}/gone");
    }

    public function test_a_folder_reached_through_a_link_is_refused(): void
    {
        symlink($this->project('orchard'), "{$this->folder}/link");

        $this->assertRefused("link {$this->folder}/link\n", 'symbolic');
    }

    public function test_an_export_inside_another_is_refused(): void
    {
        $orchard = $this->project('orchard');
        $inner = $this->project('orchard/inner');

        $this->assertRefused("orchard {$orchard}\ninner {$inner}\n", 'inside');
    }

    public function test_one_folder_listed_under_two_names_is_refused(): void
    {
        $shop = $this->project('shop');

        $this->assertRefused("shop {$shop}\nshop-2 {$shop}\n", 'two names');
    }

    public function test_a_machine_folder_and_a_twice_listed_id_are_refused(): void
    {
        $this->assertRefused("etc /etc\n", 'machine');
        $this->assertRefused("same {$this->project('one')}\nsame {$this->project('two')}\n", 'twice');
    }

    public function test_the_installation_and_the_host_logins_are_never_exported_nor_a_folder_holding_them(): void
    {
        $installation = $this->project('agent-journal');
        File::ensureDirectoryExists("{$this->folder}/home/.config/gh");

        $this->assertRefused("journal {$installation}\n", 'no agent may see');
        $this->assertRefused("inside {$installation}/storage\n", 'no agent may see');
        $this->assertRefused("projects {$this->folder}/projects\n", 'no agent may see');
        $this->assertRefused("gh {$this->folder}/home/.config/gh\n", 'no agent may see');
        $this->assertRefused("config {$this->folder}/home/.config\n", 'no agent may see');
        $this->assertRefused("deeper {$installation}/project-checkouts/clone-1/src\n", 'no agent may see');
    }

    public function test_a_clone_the_journal_keeps_in_its_installation_is_exported(): void
    {
        $clone = $this->project('agent-journal/project-checkouts/clone-1');

        $run = $this->write("clone-1 {$clone}\n");

        $this->assertSame(0, $run->getExitCode(), $run->getErrorOutput());
    }

    public function test_a_folder_holding_another_mounted_filesystem_is_refused(): void
    {
        $orchard = $this->project('orchard');
        File::put("{$this->folder}/mounts", "/dev/disk9 on {$orchard}/cache (apfs, local)\n");

        $this->assertRefused("orchard {$orchard}\n", 'mounted');
    }

    private function assertRefused(string $list, string $reason): void
    {
        $run = $this->write($list);

        $this->assertSame(1, $run->getExitCode());
        $this->assertStringContainsString($reason, $run->getErrorOutput());
        $this->assertFileDoesNotExist($this->override());
    }

    private function project(string $name): string
    {
        File::ensureDirectoryExists("{$this->folder}/projects/{$name}");

        return "{$this->folder}/projects/{$name}";
    }

    private function override(): string
    {
        return "{$this->folder}/compose.exports.yaml";
    }

    private function write(string $list): Process
    {
        File::put("{$this->folder}/project-exports.list", $list);
        File::delete($this->override());
        $process = new Process(['sh', base_path('.docker/updater/write-project-exports.sh')], base_path(), [
            'PROJECT_EXPORTS_LIST' => "{$this->folder}/project-exports.list",
            'PROJECT_EXPORTS_OVERRIDE' => $this->override(),
            'PATH' => "{$this->folder}/bin:".getenv('PATH'),
            'HOME' => "{$this->folder}/home",
            'JOURNAL_HOME' => "{$this->folder}/home",
            'JOURNAL_ROOT' => "{$this->folder}/projects/agent-journal",
        ]);
        $process->run();

        return $process;
    }
}
