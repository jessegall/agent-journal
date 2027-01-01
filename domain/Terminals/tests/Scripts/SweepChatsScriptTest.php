<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Domain\Terminals\Tests\Concerns\SweepsCopies;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The round of a user's machine through the folders of its chats, and the copies users started a chat in.
 */
#[TestSubject('resources/terminal/lib/sweep-chats.sh')]
final class SweepChatsScriptTest extends EngineTestCase
{
    use SweepsCopies;

    public function test_the_folders_of_chats_the_journal_is_done_with_go_once_in_ten_minutes(): void
    {
        $done = '01man2y684293d1728s25ysnqt';
        $working = '01man2y684293d1728s25ysnqv';
        $other = '01man2y684293d1728s25ysnqw';

        foreach ([$done, $working, $other] as $run) {
            File::ensureDirectoryExists("{$this->chats}/{$run}/projects");
        }

        File::put("{$this->chats}/kept.txt", '');

        $launcher = $this->runChat($working, "{$this->folder}/project");

        $reply = ['doneChats' => [$done, $working, '../project', 'kept.txt']];
        $this->copyOf('ada-1');
        $this->look($reply);

        $this->assertContains("chats={$done},{$working},{$other}&copies=journal/ada-1", $this->requests());
        $this->assertDirectoryDoesNotExist("{$this->chats}/{$done}");
        $this->assertDirectoryExists("{$this->chats}/{$working}");
        $this->assertDirectoryExists("{$this->chats}/{$other}");
        $this->assertFileExists("{$this->chats}/kept.txt");
        $this->assertDirectoryExists("{$this->folder}/project");

        File::ensureDirectoryExists("{$this->chats}/{$done}");
        $this->look($reply);
        $this->assertDirectoryExists("{$this->chats}/{$done}");

        $launcher->stop(0);
    }

    public function test_the_folder_goes_only_once_the_journal_has_the_end_of_each_process(): void
    {
        $chat = "{$this->chats}/01man2y684293d1728s25ysnqt";
        $end = "{$chat}/processes/01man2y684293d1728s25ysnqx.log.exit";

        File::ensureDirectoryExists(dirname($end));
        File::put($end, "key-of-the-process\n{\"signal\":\"stopped\"}\n");

        $this->look(['doneChats' => [basename($chat)]]);
        $this->assertFileExists($end);

        File::put($end, "key-of-the-process\n{\"signal\":\"stopped\"}\n");
        File::delete("{$this->chats}/.chats-checked");

        $this->environment['STATUS'] = '200';
        $this->look(['doneChats' => [basename($chat)]]);
        $this->assertDirectoryDoesNotExist($chat);
    }

    public function test_one_look_removes_only_some_of_many_folders(): void
    {
        $runs = array_map(
            static fn (int $number): string => '01man2y684293d1728s25ysn'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            range(1, 21),
        );

        foreach ($runs as $run) {
            File::ensureDirectoryExists("{$this->chats}/{$run}/projects");
        }

        $this->look(['doneChats' => $runs]);

        $this->assertSame(["{$this->chats}/{$runs[20]}"], File::glob("{$this->chats}/01man2y684293d1728s25ysn*"));
    }

    public function test_chats_that_ended_before_cost_no_programs(): void
    {
        foreach (['find', 'jq', 'cat', 'grep', 'rmdir'] as $program) {
            $count = "echo {$program} >> '{$this->folder}/started'";
            $script = "#!/bin/sh\n{$count}\nPATH=\${PATH#*:}\nexec {$program} \"\$@\"\n";

            File::put("{$this->folder}/machine/{$program}", $script);
            File::chmod("{$this->folder}/machine/{$program}", 0755);
        }

        $programsFor = function (int $count): int {
            foreach (range(1, $count) as $number) {
                $chat = sprintf('%s/01man2y684293d1728s25y%04d', $this->chats, $number);

                File::ensureDirectoryExists($chat);
                touch($chat, time() - 11 * 60);
            }

            // The first looks go through the sessions of each new chat once, some chats at a time.
            foreach ([1, 2, 3] as $look) {
                File::delete(["{$this->folder}/started", "{$this->chats}/.chats-checked"]);

                $this->look([]);

                foreach (File::directories($this->chats) as $chat) {
                    touch($chat, time() - 11 * 60);
                }
            }

            return count(File::lines("{$this->folder}/started"));
        };

        $this->assertSame($programsFor(2), $programsFor(12));
    }

    public function test_a_sign_in_goes_from_a_chat_whose_run_broke_off(): void
    {
        $broken = "{$this->chats}/01man2y684293d1728s25ysnqt";
        $running = "{$this->chats}/01man2y684293d1728s25ysnqv";
        $starting = "{$this->chats}/01man2y684293d1728s25ysnqw";

        foreach ([$broken, $running, $starting] as $chat) {
            File::ensureDirectoryExists($chat);
            File::put("{$chat}/auth.json", '{}');
        }

        File::ensureDirectoryExists("{$this->folder}/.codex");
        File::put("{$this->folder}/.codex/auth.json", '{}');

        $launcher = $this->runChat(basename($running), "{$this->folder}/project");

        touch($broken, time() - 11 * 60);
        touch($running, time() - 11 * 60);

        $this->look([]);

        $this->assertFileDoesNotExist("{$broken}/auth.json");
        $this->assertDirectoryExists($broken);
        $this->assertFileExists("{$running}/auth.json");
        $this->assertFileExists("{$starting}/auth.json");

        $launcher->stop(0);
    }

    public function test_a_chat_that_is_done_stays_while_only_its_folder_has_the_sign_in(): void
    {
        $chat = "{$this->chats}/01man2y684293d1728s25ysnqt";

        File::ensureDirectoryExists($chat);
        File::put("{$chat}/auth.json", '{}');

        $this->look(['doneChats' => [basename($chat)]]);
        $this->assertFileExists("{$chat}/auth.json");

        File::ensureDirectoryExists("{$this->folder}/.codex");
        File::put("{$this->folder}/.codex/auth.json", '{}');
        File::delete("{$this->chats}/.chats-checked");

        $this->look(['doneChats' => [basename($chat)]]);
        $this->assertDirectoryDoesNotExist($chat);
        $this->assertSame('{}', File::get("{$this->folder}/.codex/auth.json"));
    }

    public function test_a_copy_a_user_started_a_chat_in_goes_a_day_after_its_last_change(): void
    {
        $copy = $this->datedCopyOf('20261221-101500');

        $this->look([]);
        $this->assertDirectoryExists($copy);

        $this->leaveForADay($copy);
        $this->look([]);

        $this->assertDirectoryDoesNotExist(dirname($copy));
        $this->assertContains('removedFolder=20261221-101500/project', $this->requests());
    }

    public function test_such_a_copy_stays_while_a_chat_runs_in_it_or_git_finds_its_work_nowhere_else(): void
    {
        $used = $this->datedCopyOf('20261221-101500');
        $loose = $this->datedCopyOf('20261221-111500');
        $committed = $this->datedCopyOf('20261221-121500');
        $merged = $this->datedCopyOf('20261221-131500');

        File::put("{$loose}/new.txt", '');
        $this->commit($committed, 'Merged nowhere');
        $this->commit($merged, 'Merged');
        $this->git("{$this->folder}/project", 'cherry-pick', $this->git($merged, 'rev-parse', 'HEAD'));

        $launcher = $this->runChat('01man2y684293d1728s25ysnqt', $used);

        foreach ([$used, $loose, $committed, $merged] as $copy) {
            $this->leaveForADay($copy);
        }

        $this->look([]);

        $this->assertDirectoryExists($used);
        $this->assertFileExists("{$loose}/new.txt");
        $this->assertDirectoryExists($committed);
        $this->assertDirectoryDoesNotExist($merged);

        $launcher->stop(0);
    }

    /**
     * Starts what stands for the journal command of the chat, which works in the folder.
     */
    private function runChat(string $run, string $folder): InvokedProcess
    {
        File::put("{$this->folder}/launcher.sh", "sleep 60\n");
        File::ensureDirectoryExists("{$this->chats}/{$run}");

        $launcher = Process::start(['sh', "{$this->folder}/launcher.sh"]);
        $running = json_encode(['pid' => $launcher->id(), 'folder' => $folder], JSON_THROW_ON_ERROR);

        File::put("{$this->chats}/{$run}/running.json", $running);

        return $launcher;
    }

    /**
     * Has the copy stand for more than a day without a change, and lets the next look go at once.
     */
    public function test_a_kept_copy_is_read_again_only_once_git_shows_a_change(): void
    {
        $loose = $this->datedCopyOf('20261221-111500');
        $committed = $this->datedCopyOf('20261221-121500');

        File::put("{$loose}/new.txt", '');
        $this->commit($committed, 'Merged nowhere');

        foreach ([$loose, $committed] as $copy) {
            $this->leaveForADay($copy);
        }

        $this->countGit();
        $this->look([]);

        $this->assertSame(2, $this->treeReads());

        $this->look([]);
        $this->look([]);

        $this->assertSame(2, $this->treeReads());

        $this->git("{$this->folder}/project", 'cherry-pick', $this->git($committed, 'rev-parse', 'HEAD'));
        $this->look([]);

        $this->assertSame(3, $this->treeReads());
        $this->assertDirectoryDoesNotExist($committed);
        $this->assertFileExists("{$loose}/new.txt");
    }

    public function test_work_done_in_a_kept_copy_is_read_and_a_week_old_result_is_checked_again(): void
    {
        $copy = $this->datedCopyOf('20261221-111500');

        File::put("{$copy}/new.txt", '');
        $this->leaveForADay($copy);

        $this->countGit();
        $this->look([]);
        $note = $this->git($copy, 'rev-parse', '--absolute-git-dir').'/journal-kept';
        touch($note, time() - 3 * 24 * 60 * 60);
        $this->git($copy, 'add', 'new.txt');
        $this->leaveForADay($copy);
        $this->look([]);

        $this->assertSame(2, $this->treeReads());
        $this->assertFileExists("{$copy}/new.txt");

        touch($note, time() - 3 * 24 * 60 * 60);
        $this->git($copy, 'rm', '--quiet', '--force', 'new.txt');
        $this->leaveForADay($copy);
        $this->look([]);

        $this->assertDirectoryDoesNotExist($copy);
    }

    public function test_a_week_old_result_is_checked_again_for_work_git_does_not_show(): void
    {
        $copy = $this->datedCopyOf('20261221-111500');

        File::put("{$copy}/new.txt", '');
        $this->leaveForADay($copy);
        $this->look([]);

        File::delete("{$copy}/new.txt");
        $this->look([]);

        $this->assertDirectoryExists($copy);

        $note = $this->git($copy, 'rev-parse', '--absolute-git-dir').'/journal-kept';
        touch($note, time() - 8 * 24 * 60 * 60);
        touch(dirname($note).'/index', time() - 9 * 24 * 60 * 60);
        File::delete("{$this->chats}/.chats-checked");
        $this->look([]);

        $this->assertDirectoryDoesNotExist($copy);
    }

    public function test_one_look_reads_only_a_few_copies_and_the_next_reads_the_rest(): void
    {
        foreach (range(1, 7) as $number) {
            $copy = $this->datedCopyOf("20261221-11000{$number}");
            File::put("{$copy}/new.txt", '');
            $this->leaveForADay($copy);
        }

        $this->countGit();
        $this->look([]);

        $this->assertSame(5, $this->treeReads());

        $this->look([]);

        $this->assertSame(7, $this->treeReads());
    }

    /**
     * Has every git command of the terminals written down.
     */
    private function countGit(): void
    {
        $git = trim(Process::run(['sh', '-c', 'command -v git'])->throw()->output());

        File::put("{$this->folder}/machine/git", <<<SH
            #!/bin/sh
            printf '%s\n' "\$*" >> {$this->folder}/git-calls
            exec {$git} "\$@"
            SH);

        File::chmod("{$this->folder}/machine/git", 0755);
    }

    /**
     * How often git read all the files of a copy.
     */
    private function treeReads(): int
    {
        return File::lines("{$this->folder}/git-calls")->filter(
            static fn (string $call): bool => str_contains($call, ' status '),
        )->count();
    }

    private function leaveForADay(string $copy): void
    {
        touch($this->git($copy, 'rev-parse', '--absolute-git-dir').'/index', time() - 25 * 60 * 60);

        File::delete("{$this->chats}/.chats-checked");
    }
}
