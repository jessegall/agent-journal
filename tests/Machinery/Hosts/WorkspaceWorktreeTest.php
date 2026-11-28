<?php

declare(strict_types=1);

namespace Tests\Machinery\Hosts;

use App\Hosts\HelperRuns;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * resources/host-scripts/workspace-worktree.sh run for real with Git, as its helper container runs it: each agent gets
 * its own worktree of the root's committed HEAD on its own branch, reopened as it is on the next start, an interrupted
 * preparation finished only on its own receipt, and any mismatch refused with every file kept (stories 'Fork committed
 * content', 'Isolate two writers', 'Resume unfinished edits', 'Refuse a plain folder', 'Handle empty history', 'Detect
 * a collision', 'Survive preparation loss').
 */
#[TestsMachinery(HelperRuns::class)]
final class WorkspaceWorktreeTest extends TestCase
{
    private const string ENVIRONMENT = '01JENV';

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/workspace-worktree-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->root);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_first_start_forks_the_committed_head_on_the_agents_own_branch(): void
    {
        $base = $this->repositoryWithCommit();
        file_put_contents("{$this->root}/draft.txt", 'not committed');

        $prepared = $this->prepare('01JWRITER');

        $checkout = $this->checkoutOf('01JWRITER');
        $this->assertSame(
            ["ready {$base}", true, false, 'journal/'.self::ENVIRONMENT.'/01JWRITER', $base, 'ready'],
            [
                $prepared,
                is_file("{$checkout}/README.md"),
                is_file("{$checkout}/draft.txt"),
                $this->git($checkout, 'branch', '--show-current'),
                $this->receiptField('01JWRITER', 'base'),
                $this->receiptField('01JWRITER', 'state'),
            ],
        );
    }

    public function test_two_writers_get_two_checkouts_on_two_branches(): void
    {
        $this->repositoryWithCommit();

        $this->prepare('01JFIRST');
        $this->prepare('01JSECOND');

        $this->assertSame(
            ['journal/'.self::ENVIRONMENT.'/01JFIRST', 'journal/'.self::ENVIRONMENT.'/01JSECOND'],
            [
                $this->git($this->checkoutOf('01JFIRST'), 'branch', '--show-current'),
                $this->git($this->checkoutOf('01JSECOND'), 'branch', '--show-current'),
            ],
        );
    }

    public function test_a_second_start_reopens_the_worktree_with_its_edits_after_the_root_moved_on(): void
    {
        $base = $this->repositoryWithCommit();
        $this->prepare('01JWRITER');
        file_put_contents("{$this->checkoutOf('01JWRITER')}/edit.txt", 'unfinished');
        $this->commit('later.txt');

        $this->assertSame(
            ["ready {$base}", 'unfinished'],
            [$this->prepare('01JWRITER'), file_get_contents("{$this->checkoutOf('01JWRITER')}/edit.txt")],
        );
    }

    public function test_a_preparation_lost_after_its_reservation_finishes_from_the_reserved_base(): void
    {
        $base = $this->repositoryWithCommit();
        $this->prepare('01JPROBE');
        $folder = "{$this->root}/.journal/worktrees/".self::ENVIRONMENT;
        file_put_contents("{$folder}/01JWRITER.receipt", implode("\n", [
            'owner=01JWRITER',
            'branch=journal/'.self::ENVIRONMENT.'/01JWRITER',
            "checkout={$folder}/01JWRITER",
            "base={$base}",
            'state=reserved',
        ])."\n");
        $this->commit('later.txt');

        $this->assertSame(
            ["ready {$base}", $base, 'ready'],
            [
                $this->prepare('01JWRITER'),
                $this->git($this->checkoutOf('01JWRITER'), 'rev-parse', 'HEAD'),
                $this->receiptField('01JWRITER', 'state'),
            ],
        );
    }

    public function test_a_collision_a_link_or_another_agents_receipt_is_refused_with_every_file_kept(): void
    {
        $this->repositoryWithCommit();
        $this->prepare('01JPROBE');
        $folder = "{$this->root}/.journal/worktrees/".self::ENVIRONMENT;
        mkdir("{$folder}/01JPLAIN");
        file_put_contents("{$folder}/01JPLAIN/kept.txt", 'mine');
        symlink('/tmp', "{$folder}/01JLINKED");
        $this->prepare('01JOWNER');
        copy("{$folder}/01JOWNER.receipt", "{$folder}/01JTHIEF.receipt");
        $this->git($this->root, 'branch', 'journal/'.self::ENVIRONMENT.'/01JBRANCH');

        $this->assertSame(
            ['collision', 'mine', 'collision', 'foreign', 'collision'],
            [
                $this->prepare('01JPLAIN', 1),
                file_get_contents("{$folder}/01JPLAIN/kept.txt"),
                $this->prepare('01JLINKED', 1),
                $this->prepare('01JTHIEF', 1),
                $this->prepare('01JBRANCH', 1),
            ],
        );
    }

    public function test_a_plain_folder_or_a_repository_without_a_commit_is_refused_before_anything_is_made(): void
    {
        $plain = $this->prepare('01JWRITER', 1);
        $this->git($this->root, 'init', '--quiet');

        $this->assertSame(
            ['not-git', 'no-commit', false],
            [$plain, $this->prepare('01JWRITER', 1), is_dir("{$this->root}/.journal")],
        );
    }

    private function prepare(string $agent, int $exitCode = 0): string
    {
        $run = new Process(
            ['sh', base_path('resources/host-scripts/workspace-worktree.sh'), $this->root, self::ENVIRONMENT, $agent],
            env: $this->gitEnvironment(),
        );
        $run->run();

        $this->assertSame($exitCode, $run->getExitCode(), $run->getOutput().$run->getErrorOutput());

        return trim($run->getOutput());
    }

    private function repositoryWithCommit(): string
    {
        $this->git($this->root, 'init', '--quiet', '--initial-branch=main');

        return $this->commit('README.md');
    }

    private function commit(string $file): string
    {
        file_put_contents("{$this->root}/{$file}", $file);
        $this->git($this->root, 'add', $file);
        $this->git($this->root, 'commit', '--quiet', '-m', "Add {$file}");

        return $this->git($this->root, 'rev-parse', 'HEAD');
    }

    private function git(string $folder, string ...$arguments): string
    {
        $git = new Process(['git', '-C', $folder, ...$arguments], env: $this->gitEnvironment());

        return trim($git->mustRun()->getOutput());
    }

    private function checkoutOf(string $agent): string
    {
        return "{$this->root}/.journal/worktrees/".self::ENVIRONMENT."/{$agent}";
    }

    private function receiptField(string $agent, string $name): string
    {
        $receipt = (string) file_get_contents("{$this->root}/.journal/worktrees/".self::ENVIRONMENT."/{$agent}.receipt");
        preg_match("/^{$name}=(.*)$/m", $receipt, $found);

        return $found[1] ?? '';
    }

    /**
     * @return array<string, string>
     */
    private function gitEnvironment(): array
    {
        return [
            'HOME' => $this->root,
            'GIT_CONFIG_NOSYSTEM' => '1',
            'GIT_TERMINAL_PROMPT' => '0',
            'GIT_AUTHOR_NAME' => 'Owner',
            'GIT_AUTHOR_EMAIL' => 'owner@example.test',
            'GIT_COMMITTER_NAME' => 'Owner',
            'GIT_COMMITTER_EMAIL' => 'owner@example.test',
        ];
    }
}
