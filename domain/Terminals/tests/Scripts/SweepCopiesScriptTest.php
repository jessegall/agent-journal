<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Domain\Terminals\Data\CopyRemovalData;
use Domain\Terminals\Data\CopyStateData;
use Domain\Terminals\Tests\Concerns\SweepsCopies;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\ExecutableFinder;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The round of a user's machine through the copies of child agents, with real folders of git.
 */
#[TestSubject('resources/terminal/lib/sweep-copies.sh')]
final class SweepCopiesScriptTest extends EngineTestCase
{
    use SweepsCopies;

    public function test_the_hourly_round_keeps_only_the_newest_clean_copies_of_a_project(): void
    {
        $clean = 'domain/Terminals/resources/terminal/lib/clean-copy.sh';
        $place = "{$this->folder}/.local/share/journal/clean-copies/project";

        File::copy(base_path($clean), "{$this->folder}/bundle/lib/clean-copy.sh");
        File::ensureDirectoryExists($place);

        foreach ([1, 2, 3, 4] as $day) {
            File::put("{$place}/commit-{$day}.ready", '');
            touch("{$place}/commit-{$day}.ready", (int) mktime(12, 0, 0, 1, $day, 2026));
        }

        $this->look([]);

        $this->assertFileDoesNotExist("{$place}/commit-1.ready");
        $this->assertCount(3, File::glob("{$place}/*.ready"));
    }

    public function test_the_machine_reports_and_clears_its_old_cache_while_preserving_the_active_commit(): void
    {
        $clean = 'domain/Terminals/resources/terminal/lib/clean-copy.sh';
        $place = "{$this->folder}/.local/share/journal/clean-copies/project";
        $project = $this->project();
        $active = $this->git($project, 'rev-parse', 'HEAD');
        $old = str_repeat('a', 40);

        File::copy(base_path($clean), "{$this->folder}/bundle/lib/clean-copy.sh");
        File::ensureDirectoryExists($place);
        File::put("{$place}/.project", "{$project}\n");

        foreach ([$active, $old] as $commit) {
            File::ensureDirectoryExists("{$place}/{$commit}");
            File::put("{$place}/{$commit}/files", 'kept on the machine');
            File::put("{$place}/{$commit}.ready", '');
            touch("{$place}/{$commit}.ready", time() - 7200);
        }

        $this->look(['cacheToClear' => ['clean-copies' => 1024]]);

        $this->assertDirectoryExists("{$place}/{$active}");
        $this->assertDirectoryDoesNotExist("{$place}/{$old}");
        $this->assertCount(1, preg_grep('/&cleanCopiesKilobytes=[1-9]\d*&cleanCopiesClearableKilobytes=[1-9]\d*/', $this->requests()));
    }

    public function test_the_machine_clears_the_cache_of_a_project_whose_folder_is_gone(): void
    {
        $clean = 'domain/Terminals/resources/terminal/lib/clean-copy.sh';
        $copy = "{$this->folder}/.local/share/journal/clean-copies/project/".str_repeat('a', 40);

        File::copy(base_path($clean), "{$this->folder}/bundle/lib/clean-copy.sh");
        File::ensureDirectoryExists($copy);
        File::put(dirname($copy).'/.project', "{$this->folder}/gone\n");
        File::put("{$copy}/files", 'kept on the machine');
        File::put("{$copy}.ready", '');
        touch("{$copy}.ready", time() - 7200);

        $this->look(['cacheToClear' => ['clean-copies' => 1024]]);

        $this->assertDirectoryDoesNotExist($copy);
    }

    public function test_the_machine_clears_an_older_client_and_keeps_the_current_and_rollback_versions(): void
    {
        $clients = "{$this->folder}/.local/share/journal";
        $this->environment['XDG_DATA_HOME'] = dirname($clients);
        $current = str_repeat('c', 40);
        $rollback = str_repeat('b', 40);
        $old = str_repeat('a', 40);

        foreach ([$current, $rollback, $old] as $version) {
            $folder = "{$clients}/{$version}";
            File::ensureDirectoryExists($folder);
            File::put("{$folder}/launcher.sh", '#!/bin/sh');
            touch($folder, time() - 7200);
        }

        File::put("{$clients}/current", "{$current}\n");
        File::put("{$clients}/before", "{$rollback}\n");

        $this->look(['cacheToClear' => ['previous-versions' => 1024]]);

        $this->assertMatchesRegularExpression(
            '/&previousVersionsKilobytes=[1-9]\d*&previousVersionsClearableKilobytes=[1-9]\d*/',
            implode("\n", $this->requests()),
        );
        $this->assertDirectoryExists("{$clients}/{$current}");
        $this->assertDirectoryExists("{$clients}/{$rollback}");
        $this->assertDirectoryDoesNotExist("{$clients}/{$old}");
    }

    public function test_the_journal_reads_what_a_copy_holds_that_is_in_no_other_place(): void
    {
        $this->copyOf('ada-1');
        $busy = $this->copyOf('bob-2');

        File::put("{$busy}/two words.txt", 'work');
        File::put("{$busy}/vendor/ignored", '');
        $this->commit($busy, 'First step');
        $this->commit($busy, 'Second step');

        $this->look(['copiesToRead' => ['journal/bob-2', 'journal/../project']]);

        $this->assertSame(
            [
                'copies=journal/ada-1,journal/bob-2',
                implode(' ', [
                    'copy=journal/bob-2',
                    'head='.$this->git($busy, 'rev-parse', 'HEAD'),
                    'fileCount=1',
                    'commitCount=2',
                    'files[]=two words.txt',
                    'commits[]='.$this->git($busy, 'log', '-1', '--format=%h %s'),
                    'commits[]='.$this->git($busy, 'log', '-1', '--format=%h %s', 'HEAD~1'),
                ]),
            ],
            $this->requestsAboutCopies(),
        );

        $note = $this->git($busy, 'rev-parse', '--absolute-git-dir').'/journal-size';

        $this->assertGreaterThan(0, (int) File::get($note));
    }

    public function test_a_copy_without_work_of_its_own_reads_as_empty_and_goes(): void
    {
        $project = "{$this->folder}/project";
        $empty = $this->copyOf('ada-1');
        $between = $this->copyOf('bob-2');
        $unfilled = "{$this->folder}/.local/share/journal/worktrees/journal-cas-3/project";
        $busy = $this->copyOf('dee-4');

        $this->commit($project, 'Newer');
        // Its files are those of the commit before the one it stands on, as a start that broke off leaves it.
        $this->git($between, 'reset', '--quiet', '--soft', 'main');
        $this->git($project, 'worktree', 'add', '--quiet', '--no-checkout', '-b', 'journal/cas-3', $unfilled);
        $this->commit($busy, 'Its own work');

        $branches = ['journal/ada-1', 'journal/bob-2', 'journal/cas-3', 'journal/dee-4'];

        $this->look(['copiesToRead' => $branches]);

        foreach ([1 => [$empty, 0], 2 => [$between, 0], 3 => [$unfilled, 0], 4 => [$busy, 1]] as $index => [$copy, $commits]) {
            $this->assertStringContainsString(
                'head='.$this->git($copy, 'rev-parse', 'HEAD')." fileCount=0 commitCount={$commits}",
                $this->requestsAboutCopies()[$index],
            );
        }

        $this->look(['copyRemovals' => array_map(
            fn (string $copy, string $branch): CopyRemovalData => $this->removalOf($branch, $this->git($copy, 'rev-parse', 'HEAD')),
            [$empty, $between, $unfilled, $busy],
            $branches,
        )]);

        $this->assertDirectoryDoesNotExist($empty);
        $this->assertDirectoryDoesNotExist($between);
        $this->assertDirectoryDoesNotExist($unfilled);
        $this->assertDirectoryExists($busy);
        $this->assertSame(
            ['journal/dee-4', 'main'],
            explode("\n", $this->git($project, 'branch', '--format=%(refname:short)')),
        );
    }

    public function test_a_folder_without_a_copy_goes_unless_it_was_made_a_moment_ago(): void
    {
        $copies = "{$this->folder}/.local/share/journal/worktrees";
        $this->copyOf('ada-1');

        File::ensureDirectoryExists("{$copies}/journal-left-2");
        File::ensureDirectoryExists("{$copies}/journal-new-3");
        touch("{$copies}/journal-left-2", now()->subHour()->getTimestamp());
        touch("{$copies}/journal-ada-1", now()->subHour()->getTimestamp());

        $this->look([]);

        $this->assertDirectoryDoesNotExist("{$copies}/journal-left-2");
        $this->assertDirectoryExists("{$copies}/journal-new-3");
        $this->assertDirectoryExists("{$copies}/journal-ada-1/project");
        $this->assertSame(['copies=journal/ada-1,journal/new-3'], $this->requestsAboutCopies());
    }

    public function test_a_commit_counts_as_merged_when_its_change_is_on_the_branch_it_came_from(): void
    {
        $project = "{$this->folder}/project";
        $contained = $this->copyOf('ada-1');
        $taken = $this->copyOf('bob-2');

        $this->commit($contained, 'Contained');
        $this->commit($taken, 'Taken over');
        $this->commit($project, 'Meanwhile');

        // Both ways a parent takes work over: a merge, and the same change under another id.
        $this->git($project, 'merge', '--quiet', '--no-edit', 'journal/ada-1');
        $this->git($project, 'cherry-pick', 'journal/bob-2');
        $this->git($taken, 'merge', '--quiet', '--no-edit', 'journal/ada-1');

        $this->look(['copiesToRead' => ['journal/ada-1', 'journal/bob-2']]);

        $this->assertStringContainsString('commitCount=0', $this->requestsAboutCopies()[1]);
        $this->assertStringContainsString('commitCount=0', $this->requestsAboutCopies()[2]);
    }

    public function test_a_copy_goes_with_its_branch_when_it_stands_as_the_journal_read_it(): void
    {
        $copy = $this->copyOf('ada-1');
        $head = $this->git($copy, 'rev-parse', 'HEAD');

        File::put("{$copy}/lingering.txt", "a line\n");

        $this->look(['copyRemovals' => [$this->removalOf('journal/ada-1', $head, ['lingering.txt'])]]);

        $this->assertDirectoryDoesNotExist(dirname($copy));
        $this->assertSame('main', $this->git("{$this->folder}/project", 'branch', '--format=%(refname:short)'));

        $changes = $this->changesFile('ada-1', $head);
        $this->assertSame("removedCopy=journal/ada-1 changes={$changes}", $this->requestsAboutCopies()[1]);

        $this->git("{$this->folder}/project", 'apply', $changes);
        $this->assertSame("a line\n", File::get("{$this->folder}/project/lingering.txt"));
    }

    public function test_a_copy_with_anything_new_stays_and_the_journal_reads_it_again(): void
    {
        $loose = $this->copyOf('ada-1');
        $moved = $this->copyOf('bob-2');
        $unmerged = $this->copyOf('eve-3');

        $head = $this->git($loose, 'rev-parse', 'HEAD');

        File::put("{$loose}/lingering.txt", '');
        File::put("{$loose}/new.txt", '');
        $this->commit($moved, 'After the look');
        $this->commit($unmerged, 'Merged nowhere');

        $this->look(['copyRemovals' => [
            $this->removalOf('journal/ada-1', $head, ['lingering.txt']),
            $this->removalOf('journal/bob-2', $head),
            $this->removalOf('journal/eve-3', $this->git($unmerged, 'rev-parse', 'HEAD')),
        ]]);

        $this->assertFileExists("{$loose}/new.txt");
        $this->assertDirectoryExists($moved);
        $this->assertDirectoryExists($unmerged);

        foreach (['ada-1', 'bob-2', 'eve-3'] as $index => $agent) {
            $this->assertStringStartsWith("kept=1 copy=journal/{$agent} ", $this->requestsAboutCopies()[$index + 1]);
        }
    }

    public function test_a_forced_removal_takes_all_and_keeps_the_loose_files_as_a_patch_for_a_week(): void
    {
        $copy = $this->copyOf('ada-1');

        $this->commit($copy, 'Merged nowhere');
        File::put("{$copy}/work.txt", 'work');

        $head = $this->git($copy, 'rev-parse', 'HEAD');

        $this->look(['copyRemovals' => [CopyRemovalData::byForce('journal/ada-1')]]);

        $changes = $this->changesFile('ada-1', $head);

        $this->assertDirectoryDoesNotExist($copy);
        $this->assertStringContainsString("on commit {$head}", File::get($changes));

        touch($changes, now()->subDays(6)->getTimestamp());
        $this->look([]);
        $this->assertFileExists($changes);

        touch($changes, now()->subDays(9)->getTimestamp());
        $this->look([]);
        $this->assertFileDoesNotExist($changes);
    }

    public function test_work_that_is_only_staged_stays_and_an_agreed_removal_keeps_both_versions(): void
    {
        $project = $this->project();
        $this->commit($project, 'Notes');
        $alone = $this->copyOf('ada-1');
        $partly = $this->copyOf('bob-2');

        foreach ([$alone => 'notes', $partly => 'partly'] as $copy => $working) {
            File::put("{$copy}/notes", "staged\n");
            $this->git($copy, 'add', 'notes');
            File::put("{$copy}/notes", $working === 'notes' ? 'Notes' : "working\n");
        }

        $head = $this->git($alone, 'rev-parse', 'HEAD');

        $this->look(['copyRemovals' => [
            $this->removalOf('journal/ada-1', $head),
            $this->removalOf('journal/bob-2', $head),
        ]]);

        $this->assertDirectoryExists($alone);
        $this->assertDirectoryExists($partly);
        $this->assertStringContainsString('fileCount=1', $this->requestsAboutCopies()[1]);
        $this->assertStringContainsString('fileCount=1', $this->requestsAboutCopies()[2]);

        File::delete("{$this->folder}/requests");
        $this->look(['copyRemovals' => [
            CopyRemovalData::byForce('journal/ada-1'),
            CopyRemovalData::byForce('journal/bob-2'),
        ]]);

        $this->assertDirectoryDoesNotExist($alone);
        $this->assertDirectoryDoesNotExist($partly);

        foreach ([
            $this->stagedChangesFile('ada-1', $head) => "staged\n",
            $this->stagedChangesFile('bob-2', $head) => "staged\n",
            $this->changesFile('bob-2', $head) => "working\n",
        ] as $patch => $content) {
            $this->git($project, 'apply', $patch);
            $this->assertSame($content, File::get("{$project}/notes"));
            $this->git($project, 'checkout', '--', 'notes');
        }
    }

    public function test_between_two_hourly_rounds_it_reads_and_removes_only_the_copies_the_journal_names(): void
    {
        $this->copyOf('ada-1');
        $asked = $this->copyOf('bob-2');
        $gone = $this->copyOf('eve-3');
        $head = $this->git($gone, 'rev-parse', 'HEAD');

        $this->look([]);
        File::delete("{$this->folder}/requests");

        $named = ['copiesToRead' => ['journal/bob-2'], 'copyRemovals' => [$this->removalOf('journal/eve-3', $head)]];

        $this->look([], hourPassed: false, minuteReply: $named);

        $sent = $this->requestsAboutCopies();

        $this->assertDirectoryDoesNotExist($gone);
        $this->assertDirectoryExists($asked);
        $this->assertCount(2, $sent);
        $this->assertStringStartsWith('removedCopy=journal/eve-3 ', $sent[0]);
        $this->assertStringStartsWith('copy=journal/bob-2 ', $sent[1]);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_many_removals_are_read_with_as_few_programs_as_one(bool $isHourly): void
    {
        $this->copyOf('ada-1');
        $this->look([]);

        // A command that runs, so the round of every minute asks the journal which commands are over.
        $command = Process::env([...$this->environment, 'JOURNAL_SEGMENT' => (string) Str::ulid()])
            ->start('exec sleep 600');

        $forOne = $this->readersStartedFor(1, $isHourly);
        $forMany = $this->readersStartedFor(20, $isHourly);

        $command->signal(SIGKILL);

        $this->assertGreaterThan(0, $forOne);
        $this->assertSame($forOne, $forMany);
    }

    /**
     * How often a round starts jq when the journal names so many copies that are not on this machine.
     */
    private function readersStartedFor(int $removals, bool $isHourly): int
    {
        $runs = "{$this->folder}/jq-runs";
        $program = new ExecutableFinder()->find('jq');

        File::put($runs, '');
        File::put("{$this->folder}/machine/jq", "#!/bin/sh\necho jq >> {$runs}\nexec {$program} \"\$@\"\n");
        File::chmod("{$this->folder}/machine/jq", 0755);

        $named = [];

        foreach (range(1, $removals) as $number) {
            $named['copyRemovals'][] = $this->removalOf("journal/gone-{$number}", str_repeat('a', 40));
        }

        if ($isHourly) {
            $this->look($named);
        } else {
            $this->look([], hourPassed: false, minuteReply: $named);
        }

        return substr_count(File::get($runs), 'jq');
    }

    /**
     * What the journal answers to have the copy removed as it was read.
     *
     * @param  string  $branch
     * @param  string  $head
     * @param  list<string>  $lostFiles
     * @return CopyRemovalData
     */
    private function removalOf(string $branch, string $head, array $lostFiles = []): CopyRemovalData
    {
        $state = new CopyStateData($head, $lostFiles, count($lostFiles), [], 0);

        return CopyRemovalData::asRead($branch, $state, $lostFiles);
    }

    /**
     * The file with the loose files of a copy that was removed.
     */
    private function changesFile(string $agent, string $head): string
    {
        return "{$this->folder}/.local/share/journal/kept-changes/journal-{$agent}-".substr($head, 0, 12).'.patch';
    }

    /**
     * The file with what was staged in a copy that was removed.
     */
    private function stagedChangesFile(string $agent, string $head): string
    {
        return str_replace('.patch', '-staged.patch', $this->changesFile($agent, $head));
    }
}
