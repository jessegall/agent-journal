<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Projects/resources/file-transfer/lib/branch-bundle.sh')]
final class BranchBundleScriptTest extends EngineTestCase
{
    public function test_a_selected_commit_goes_out_and_only_the_returned_branch_changes_at_home(): void
    {
        $folder = $this->temporaryFolder();
        $result = $this->runBundleFixture($folder, 'round_trip');

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertSame('main', trim($this->git($folder.'/owner', 'branch', '--show-current')));
        $this->assertSame("parent changes\n", File::get($folder.'/owner/work.txt'));
        $this->assertSame("agent changes\n", $this->git($folder.'/owner', 'show', 'journal/agent:work.txt'));
        $this->assertSame('journal/agent', trim($this->git($folder.'/machine', 'branch', '--show-current')));
        $this->assertStringNotContainsString('secret', $this->git($folder.'/machine', 'branch', '--list'));
    }

    public function test_a_private_file_refuses_a_bundle_even_after_it_was_removed_from_the_branch(): void
    {
        $folder = $this->temporaryFolder();
        $result = $this->runBundleFixture($folder, 'refuse_private');

        $this->assertSame(1, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString('refused private', $result->errorOutput());
        $this->assertFileDoesNotExist($folder.'/out.bundle');
    }

    public function test_the_machine_can_upload_only_new_commits_and_the_store_can_serve_the_full_branch(): void
    {
        $folder = $this->temporaryFolder();
        $result = $this->runBundleFixture($folder, 'incremental_round_trip');

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertSame("agent changes\n", $this->git($folder.'/owner', 'show', 'journal/agent:work.txt'));
        $this->assertSame("start\n", File::get($folder.'/owner/work.txt'));
        $this->assertLessThan(File::size($folder.'/back.bundle'), File::size($folder.'/next.bundle'));
    }

    public function test_a_snapshot_preserves_the_branch_index_and_loose_files(): void
    {
        $folder = $this->temporaryFolder();
        $result = $this->runBundleFixture($folder, 'move_snapshot');

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertSame($this->git($folder.'/owner', 'rev-parse', 'HEAD'), $this->git($folder.'/machine', 'rev-parse', 'HEAD'));
        $this->assertSame("staged\n", $this->git($folder.'/machine', 'show', ':work.txt'));
        $this->assertSame("working\n", File::get($folder.'/machine/work.txt'));
        $this->assertSame("loose\n", File::get($folder.'/machine/loose.txt'));
        $this->assertSame($this->git($folder.'/owner', 'status', '--porcelain'), $this->git($folder.'/machine', 'status', '--porcelain'));
    }

    /**
     * The Git command's result in one of the fixture repositories.
     */
    private function git(string $folder, string ...$arguments): string
    {
        return Process::path($folder)->run(['git', ...$arguments])->throw()->output();
    }

    /**
     * A private fixture folder without any of the user's Git settings or files.
     */
    private function temporaryFolder(): string
    {
        $folder = sys_get_temp_dir().'/branch-bundle-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        return $folder;
    }

    /**
     * The result of carrying out a bundle operation with real Git repositories.
     */
    private function runBundleFixture(string $folder, string $action): ProcessResult
    {
        return Process::path($folder)->run([
            'sh',
            base_path('domain/Projects/tests/Support/scripts/branch-bundle.sh'),
            base_path('domain/Projects/resources/file-transfer'),
            $action,
        ]);
    }
}
