<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use Domain\Terminals\Data\CopyRemovalData;
use Domain\Terminals\Tests\Support\BundlesTerminalPrograms;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Terminal\RunsContainerCommands;

/**
 * Plays a user's machine with a project, copies of it and the folders of chats, and has its terminals look after them.
 */
trait SweepsCopies
{
    use BundlesTerminalPrograms;
    use RunsContainerCommands;

    private string $folder;

    /**
     * The folder of the chats, in that of the project as on a user's machine.
     */
    private string $chats;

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

        $this->chats = "{$this->folder}/project/.journal/host/chats";

        $this->environment = [
            ...$this->containerEnvironmentIn($this->folder, "{$this->chats}/one"),
            'HOME' => $this->folder,
        ];

        $this->bundleTerminalPrograms("{$this->folder}/bundle");

        File::put("{$this->folder}/machine/getconf", "#!/bin/sh\nprintf '999999\\n'\n");
        File::chmod("{$this->folder}/machine/getconf", 0755);
        File::put("{$this->folder}/machine/sysctl", "#!/bin/sh\nprintf '{ 0.00 0.00 0.00 }\\n8\\n'\n");
        File::chmod("{$this->folder}/machine/sysctl", 0755);

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->folder));
    }

    /**
     * Makes the copy of a project a child agent has, with a library installed in it that git ignores, and gives its
     * folder.
     */
    private function copyOf(string $agent): string
    {
        $project = $this->project();
        $copy = "{$this->folder}/.local/share/journal/worktrees/journal-{$agent}/project";

        $this->git($project, 'worktree', 'add', '--quiet', '-b', "journal/{$agent}", $copy);
        $this->git($project, 'config', "branch.journal/{$agent}.journalBase", 'main');

        File::ensureDirectoryExists("{$copy}/vendor");
        File::put("{$copy}/vendor/library", '');

        return $copy;
    }

    /**
     * Makes the copy a user started a chat in at the time, on no branch, and gives its folder.
     */
    private function datedCopyOf(string $time): string
    {
        $copy = "{$this->folder}/.local/share/journal/worktrees/{$time}/project";

        $this->git($this->project(), 'worktree', 'add', '--quiet', '--detach', $copy);

        return $copy;
    }

    /**
     * The folder of the project, a repository with one commit.
     */
    private function project(): string
    {
        $project = "{$this->folder}/project";

        if (! File::isDirectory("{$project}/.git")) {
            File::put("{$project}/.gitignore", "/vendor\n/.journal\n");

            $this->git($project, 'init', '--quiet', '--initial-branch', 'main');
            $this->git($project, 'add', '.gitignore');
            $this->git($project, 'commit', '--quiet', '--message', 'Start');
        }

        return $project;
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
     * Each request the machine sent to the journal, its fields with a space between them.
     *
     * @return list<string>
     */
    private function requests(): array
    {
        if (! File::exists("{$this->folder}/requests")) {
            return [];
        }

        return File::lines("{$this->folder}/requests")->filter()->values()->all();
    }

    /**
     * The requests about copies, without the one that says how much the folders hold.
     *
     * @return list<string>
     */
    private function requestsAboutCopies(): array
    {
        return array_values(preg_grep('/^chatProject=/', $this->requests(), PREG_GREP_INVERT));
    }

    /**
     * Looks once as a waiter does every minute, with a journal that gives the answer.
     *
     * @param  array<string, list<string|CopyRemovalData>>  $reply  what the hourly round about copies hears
     * @param  bool  $hourPassed
     * @param  array<string, list<string|CopyRemovalData>>  $minuteReply  what the round of every minute hears
     * @return void
     */
    private function look(array $reply, bool $hourPassed = true, array $minuteReply = []): void
    {
        File::put("{$this->folder}/answer.json", json_encode($reply, JSON_THROW_ON_ERROR));
        File::put("{$this->folder}/minute.json", json_encode($minuteReply, JSON_THROW_ON_ERROR));

        File::put("{$this->folder}/machine/curl", <<<SH
            #!/bin/sh
            cat > /dev/null
            line=
            for word; do
                case "\$word" in
                    chats=* | kept=* | copy=* | copies=* | head=* | *Count=* | files* | commits* | removedCopy=* | \
                        changes=* | removedFolder=* | temporaryKilobytes=* | chatProject=*)
                        line="\$line \$word"
                        ;;
                esac
            done
            [ -z "\$line" ] || printf '%s\\n' "\${line# }" >> {$this->folder}/requests
            [ -z "\${AWAY:-}" ] || exit 22
            case " \$* " in
                *' --write-out '*) printf '%s' "\${STATUS:-503}" ;;
                *' running='*) cat {$this->folder}/minute.json ;;
                *) cat {$this->folder}/answer.json ;;
            esac
            SH);

        File::chmod("{$this->folder}/machine/curl", 0755);
        File::delete("{$this->chats}/.commands-checked");

        if ($hourPassed && File::exists("{$this->chats}/.copies-checked")) {
            touch("{$this->chats}/.copies-checked", time() - 3_720);
        }

        $script = "{$this->folder}/bundle/end-commands.sh";
        $words = ['sh', $script, '--check', $this->chats, 'http://journal.test'];

        Process::env($this->environment)->run($words)->throw();
    }
}
