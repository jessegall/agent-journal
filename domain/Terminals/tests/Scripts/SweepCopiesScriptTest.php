<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Domain\Terminals\Data\CopyRemovalData;
use Domain\Terminals\Data\CopyStateData;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\RunsContainerCommands;

/**
 * The round of a user's machine through the copies of subagents, with real folders of git.
 */
#[ScriptTest('resources/terminal/lib/sweep-copies.sh')]
final class SweepCopiesScriptTest extends EngineTestCase
{
    use RunsContainerCommands;

    private string $folder;

    /**
     * @var array<string, string>
     */
    private array $environment;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/sweep-copies-'.Str::random(8);

        $this->environment = [
            ...$this->containerEnvironmentIn($this->folder, "{$this->folder}/chats/one"),
            'HOME' => $this->folder,
        ];

        File::ensureDirectoryExists("{$this->folder}/chats/one");
        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->folder));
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
            $this->requests(),
        );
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

        $this->assertStringContainsString('commitCount=0', $this->requests()[1]);
        $this->assertStringContainsString('commitCount=0', $this->requests()[2]);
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
        $this->assertSame("removedCopy=journal/ada-1 changes={$changes}", $this->requests()[1]);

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
            $this->assertStringStartsWith("kept=1 copy=journal/{$agent} ", $this->requests()[$index + 1]);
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

    public function test_the_folders_of_chats_the_journal_is_done_with_go_once_in_ten_minutes(): void
    {
        $done = '01man2y684293d1728s25ysnqt';
        $working = '01man2y684293d1728s25ysnqv';
        $other = '01man2y684293d1728s25ysnqw';

        foreach ([$done, $working, $other] as $run) {
            File::ensureDirectoryExists("{$this->folder}/chats/{$run}/projects");
        }

        File::put("{$this->folder}/chats/kept.txt", '');
        File::put("{$this->folder}/launcher.sh", "sleep 60\n");

        $launcher = Process::start(['sh', "{$this->folder}/launcher.sh"]);

        File::put(
            "{$this->folder}/chats/{$working}/running.json",
            json_encode(['pid' => $launcher->id()], JSON_THROW_ON_ERROR),
        );

        $answer = ['doneChats' => [$done, $working, '../project', 'kept.txt']];
        $this->copyOf('ada-1');
        $this->look($answer);

        $this->assertContains("chats={$done},{$working},{$other}&copies=journal/ada-1", $this->requests());
        $this->assertDirectoryDoesNotExist("{$this->folder}/chats/{$done}");
        $this->assertDirectoryExists("{$this->folder}/chats/{$working}");
        $this->assertDirectoryExists("{$this->folder}/chats/{$other}");
        $this->assertFileExists("{$this->folder}/chats/kept.txt");
        $this->assertDirectoryExists("{$this->folder}/project");

        File::ensureDirectoryExists("{$this->folder}/chats/{$done}");
        $this->look($answer);
        $this->assertDirectoryExists("{$this->folder}/chats/{$done}");

        $launcher->stop(0);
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
     * Makes the copy of a project a subagent has, with a library installed in it that git ignores, and gives its folder.
     */
    private function copyOf(string $agent): string
    {
        $project = "{$this->folder}/project";
        $copy = "{$this->folder}/.local/share/journal/worktrees/journal-{$agent}/project";

        if (! File::isDirectory($project)) {
            File::ensureDirectoryExists($project);
            File::put("{$project}/.gitignore", "/vendor\n");

            $this->git($project, 'init', '--quiet', '--initial-branch', 'main');
            $this->git($project, 'add', '.gitignore');
            $this->git($project, 'commit', '--quiet', '--message', 'Start');
        }

        $this->git($project, 'worktree', 'add', '--quiet', '-b', "journal/{$agent}", $copy);
        $this->git($project, 'config', "branch.journal/{$agent}.journalBase", 'main');

        File::ensureDirectoryExists("{$copy}/vendor");
        File::put("{$copy}/vendor/library", '');

        return $copy;
    }

    /**
     * Commits a file named after the subject.
     */
    private function commit(string $folder, string $subject): void
    {
        $file = Str::slug($subject);

        File::put("{$folder}/{$file}", $subject);

        $this->git($folder, 'add', $file);
        $this->git($folder, 'commit', '--quiet', '--message', $subject);
    }

    /**
     * Runs git in the folder and gives what it prints.
     */
    private function git(string $folder, string ...$words): string
    {
        $author = ['-c', 'user.name=Ada', '-c', 'user.email=ada@example.com'];

        return trim(Process::path($folder)->run(['git', ...$author, ...$words])->throw()->output());
    }

    /**
     * Each request the machine sent to the journal about copies, its fields with a space between them.
     *
     * @return list<string>
     */
    private function requests(): array
    {
        return File::lines("{$this->folder}/requests")->filter()->values()->all();
    }

    /**
     * Looks once as a waiter does every minute, with a journal that gives the answer.
     *
     * @param  array<string, list<string|CopyRemovalData>>  $answer
     */
    private function look(array $answer): void
    {
        File::put("{$this->folder}/answer.json", json_encode($answer, JSON_THROW_ON_ERROR));

        File::put("{$this->folder}/machine/curl", <<<SH
            #!/bin/sh
            cat > /dev/null
            line=
            for word; do
                case "\$word" in
                    chats=* | kept=* | copy=* | copies=* | head=* | *Count=* | files* | commits* | removedCopy=* | \
                        changes=*)
                        line="\$line \$word"
                        ;;
                esac
            done
            [ -z "\$line" ] || printf '%s\\n' "\${line# }" >> {$this->folder}/requests
            cat {$this->folder}/answer.json
            SH);

        File::chmod("{$this->folder}/machine/curl", 0755);
        File::delete("{$this->folder}/chats/.commands-checked");

        $script = "{$this->folder}/bundle/end-commands.sh";
        $words = ['sh', $script, '--check', "{$this->folder}/chats", 'http://journal.test'];

        Process::env($this->environment)->run($words)->throw();
    }
}
