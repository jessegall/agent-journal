<?php

declare(strict_types=1);

namespace Tests\Machinery\Hosts;

use App\Hosts\HelperRuns;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * resources/host-scripts/project-import.sh run for real with Git against a stand-in volume: a clone is published once
 * with its receipt, a lost connection leaves nothing published, a stale attempt writes nothing, partial staging is
 * cloned again, and an already published project completes its publication without cloning (stories 'Clone a
 * repository', 'Retry network failure', 'Recover publication').
 */
#[TestsMachinery(HelperRuns::class)]
final class ProjectImportScriptTest extends TestCase
{
    private string $folder;

    private string $volume;

    private string $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/project-import-'.bin2hex(random_bytes(6));
        $this->volume = "{$this->folder}/volume";
        $this->repository = "{$this->folder}/origin";
        File::makeDirectory($this->volume, 0o700, true);
        $this->git($this->folder, 'init', '--quiet', '--initial-branch=main', $this->repository);
        file_put_contents("{$this->repository}/README.md", 'shop');
        $this->git($this->repository, 'add', 'README.md');
        $this->git($this->repository, 'commit', '--quiet', '-m', 'First.');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_a_clone_is_published_with_its_receipt_and_its_private_journal_folder_ignored(): void
    {
        $this->assertSame('ok 1', $this->import('1'));
        $this->assertSame(
            [true, true, '', 'attempt=1'],
            [
                is_file("{$this->volume}/project/README.md"),
                is_dir("{$this->volume}/project/.journal"),
                $this->git("{$this->volume}/project", 'status', '--porcelain'),
                strtok((string) file_get_contents("{$this->volume}/project/.journal/import-receipt"), "\n"),
            ],
        );
    }

    public function test_a_lost_connection_publishes_nothing_and_a_retry_clones_again(): void
    {
        $this->assertSame('network', $this->import('1', 'file:///nowhere/shop.git'));
        $this->assertFalse(is_dir("{$this->volume}/project"));

        mkdir("{$this->volume}/staging/2/half", 0o700, true);
        $this->assertSame('ok 2', $this->import('2'));
        $this->assertFalse(is_dir("{$this->volume}/staging/2"));
    }

    public function test_a_stale_attempt_writes_nothing_and_a_published_project_completes_without_cloning(): void
    {
        $this->assertSame('ok 3', $this->import('3'));
        file_put_contents("{$this->volume}/project/mine.txt", 'kept');

        $this->assertSame('stale 2', $this->import('2'));
        $this->assertSame('ok 3', $this->import('4'));
        $this->assertSame('kept', file_get_contents("{$this->volume}/project/mine.txt"));
    }

    public function test_an_address_that_reads_as_an_option_or_an_attempt_that_is_no_number_is_refused(): void
    {
        $this->assertSame(
            ['refused-url', 'refused-url'],
            [$this->import('1', '--upload-pack=x'), $this->import('one')],
        );
    }

    private function import(string $attempt, string|null $repository = null): string
    {
        $script = base_path('resources/host-scripts/project-import.sh');
        $run = new Process(
            ['sh', $script, $this->volume, $repository ?? "file://{$this->repository}", $attempt],
            env: ['GIT_ALLOW_PROTOCOL' => 'file', 'PATH' => (string) getenv('PATH')],
        );
        $run->run();

        return trim($run->getOutput());
    }

    private function git(string $folder, string ...$arguments): string
    {
        $git = new Process(['git', '-C', $folder, ...$arguments], env: [
            'GIT_AUTHOR_NAME' => 'Owner', 'GIT_AUTHOR_EMAIL' => 'owner@example.test',
            'GIT_COMMITTER_NAME' => 'Owner', 'GIT_COMMITTER_EMAIL' => 'owner@example.test',
            'HOME' => $this->folder, 'GIT_CONFIG_NOSYSTEM' => '1',
        ]);

        return trim($git->mustRun()->getOutput());
    }
}
