<?php

declare(strict_types=1);

namespace Tests\Machinery\Hosts;

use App\Hosts\HelperContainerRunner;
use App\Projects\Enums\ProjectCloneResult;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * project-import.sh run for real with Git on a mock volume: a clone is published once with its receipt, a lost
 * connection or a stale attempt publishes nothing, and a published project finishes without cloning again (stories
 * 'Clone a repository', 'Retry network failure', 'Recover publication').
 */
#[TestsMachinery(HelperContainerRunner::class)]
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
        $this->assertSame([ProjectCloneResult::Published, 1], $this->import('1'));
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

    public function test_a_private_clone_runs_the_same_steps_with_its_lease_header_set(): void
    {
        [$result] = $this->import('1', null, [
            'GIT_CONFIG_COUNT' => '1',
            'GIT_CONFIG_KEY_0' => 'http.extraHeader',
            'GIT_CONFIG_VALUE_0' => 'X-Journal-Transfer-Lease: lease-token',
        ]);

        $this->assertSame(ProjectCloneResult::Published, $result);
        $this->assertStringNotContainsString('lease-token', (string) file_get_contents("{$this->volume}/project/.git/config"));
    }

    public function test_a_lost_connection_publishes_nothing_and_a_retry_clones_again(): void
    {
        $this->assertSame([ProjectCloneResult::Network, 0], $this->import('1', 'file:///nowhere/shop.git'));
        $this->assertFalse(is_dir("{$this->volume}/project"));

        mkdir("{$this->volume}/staging/2/half", 0o700, true);
        $this->assertSame([ProjectCloneResult::Published, 2], $this->import('2'));
        $this->assertFalse(is_dir("{$this->volume}/staging/2"));
    }

    public function test_a_stale_attempt_writes_nothing_and_a_published_project_completes_without_cloning(): void
    {
        $this->assertSame([ProjectCloneResult::Published, 3], $this->import('3'));
        file_put_contents("{$this->volume}/project/mine.txt", 'kept');

        $this->assertSame([ProjectCloneResult::Stale, 2], $this->import('2'));
        $this->assertSame([ProjectCloneResult::Published, 3], $this->import('4'));
        $this->assertSame('kept', file_get_contents("{$this->volume}/project/mine.txt"));
    }

    public function test_an_address_that_reads_as_an_option_or_an_attempt_that_is_no_number_is_refused(): void
    {
        $this->assertSame(
            [[ProjectCloneResult::RefusedUrl, 0], [ProjectCloneResult::RefusedUrl, 0]],
            [$this->import('1', '--upload-pack=x'), $this->import('one')],
        );
    }

    /**
     * Runs the import script and reads what it printed: the result and the generation it published or found.
     *
     * @param  array<string, string>  $environment
     * @return array{ProjectCloneResult, int}
     */
    private function import(string $attempt, string|null $repository = null, array $environment = []): array
    {
        $script = base_path('resources/host-scripts/project-import.sh');
        $run = new Process(
            ['sh', $script, $this->volume, $repository ?? "file://{$this->repository}", $attempt],
            env: ['GIT_ALLOW_PROTOCOL' => 'file', 'PATH' => (string) getenv('PATH'), ...$environment],
        );
        $run->run();
        $printed = trim($run->getOutput());

        return [ProjectCloneResult::fromPrinted($printed), (int) (explode(' ', $printed)[1] ?? 0)];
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
