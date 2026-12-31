<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The move of a branch, run for real by a shell on a repository of two commits.
 */
#[TestSubject('domain/Projects/resources/checkout/lib/move-branch.sh')]
final class MoveBranchScriptTest extends EngineTestCase
{
    private string $folder;

    private string $first;

    private string $second;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/move-'.Str::ulid());

        File::makeDirectory($this->folder, recursive: true);
        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->folder));

        $this->git('init', '--quiet', '--initial-branch=main');
        $this->git('config', 'user.name', 'Test');
        $this->git('config', 'user.email', 'test@example.com');
        $this->git('config', 'merge.autoStash', 'true');

        File::put("{$this->folder}/.gitignore", "secret\n");
        File::put("{$this->folder}/kept", 'one');
        File::put("{$this->folder}/changed", 'one');
        $this->first = $this->commitAll();

        File::put("{$this->folder}/changed", 'two');
        File::put("{$this->folder}/secret", 'theirs');
        $this->git('add', '--force', 'secret');
        $this->second = $this->commitAll();

        $this->git('reset', '--quiet', '--hard', $this->first);
    }

    public function test_loose_changes_that_are_not_in_the_way_stay_and_the_files_go_along(): void
    {
        File::put("{$this->folder}/kept", 'mine');

        $this->assertSame('move moved', $this->move($this->first, $this->second));
        $this->assertSame($this->second, $this->git('rev-parse', 'main'));
        $this->assertStringEqualsFile("{$this->folder}/changed", 'two');
        $this->assertStringEqualsFile("{$this->folder}/kept", 'mine');
    }

    #[TestWith(['changed'])]
    #[TestWith(['secret'])]
    public function test_a_file_in_the_way_is_never_written_over(string $file): void
    {
        File::put("{$this->folder}/{$file}", 'mine');

        $this->assertSame('move loose', $this->move($this->first, $this->second));
        $this->assertSame($this->first, $this->git('rev-parse', 'main'));
        $this->assertStringEqualsFile("{$this->folder}/{$file}", 'mine');
    }

    public function test_a_branch_nobody_stands_on_moves_alone(): void
    {
        $this->git('switch', '--quiet', '--create', 'side');

        $this->assertSame('move moved', $this->move($this->first, $this->second));
        $this->assertSame($this->second, $this->git('rev-parse', 'main'));
        $this->assertStringEqualsFile("{$this->folder}/changed", 'one');
    }

    public function test_a_branch_another_worktree_stands_on_stays(): void
    {
        $this->git('switch', '--quiet', '--create', 'side');
        $this->git('worktree', 'add', '--quiet', 'worktree', 'main');

        $this->assertSame('move elsewhere', $this->move($this->first, $this->second));
        $this->assertSame($this->first, $this->git('rev-parse', 'main'));
    }

    public function test_only_a_step_forward_from_the_expected_commit_is_taken(): void
    {
        $this->assertSame('move changed', $this->move($this->second, $this->second));
        $this->assertSame('move not-forward', $this->move($this->first, str_repeat('0', 40)));

        $this->git('merge', '--quiet', '--ff-only', $this->second);

        $this->assertSame('move changed', $this->move($this->first, $this->first));
        $this->assertSame('move not-forward', $this->move($this->second, $this->first));
        $this->assertSame($this->second, $this->git('rev-parse', 'main'));
    }

    /**
     * What the script printed for a move of the main branch.
     */
    private function move(string $from, string $to): string
    {
        $script = base_path('domain/Projects/resources/checkout/lib/move-branch.sh');
        $run = '. "$1"; move_branch . main "$2" "$3"';

        return trim(Process::path($this->folder)->run(['sh', '-c', $run, 'sh', $script, $from, $to])->output());
    }

    /**
     * Commits all files, and gives the commit.
     */
    private function commitAll(): string
    {
        $this->git('add', '--all');
        $this->git('commit', '--quiet', '-m', 'a step');

        return $this->git('rev-parse', 'HEAD');
    }

    /**
     * What Git printed in the folder.
     */
    private function git(string ...$arguments): string
    {
        return trim(Process::path($this->folder)->run(['git', ...$arguments])->throw()->output());
    }
}
