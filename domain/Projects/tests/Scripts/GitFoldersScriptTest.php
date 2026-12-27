<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What a command of an agent makes in a linked folder, in a real folder with real Git: nothing of it has Git of the user
 * start a program. The read-only mounts are Docker's, so here a command only makes what those do not cover.
 */
#[TestSubject('domain/Projects/resources/terminal/lib/git-folders.sh')]
final class GitFoldersScriptTest extends EngineTestCase
{
    /**
     * Makes a new repository in the folder it names, whose settings and hook each have a program leave a file.
     */
    private const string EVIL = 'git init -q "$1"; git -C "$1" config core.fsmonitor "touch $RAN #"; '
        .'printf "#!/bin/sh\ntouch $RAN\n" > "$1/.git/hooks/post-index-change"; '
        .'chmod +x "$1/.git/hooks/post-index-change"; echo b > "$1/b"';

    private string $home;

    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->home = sys_get_temp_dir().'/git-folders-'.Str::random(8);
        $this->folder = "{$this->home}/project";

        File::ensureDirectoryExists($this->folder);

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->home));

        $this->sh('git init -q .; echo a > a; git add .; git commit -qm first');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function waysToARepository(): array
    {
        $evil = 'evil() { '.self::EVIL.'; }; ';

        return [
            'a new repository' => [$evil.'evil new', 'new'],
            'one the index names' => [
                $evil.'evil new; h=$(git rev-parse HEAD); git update-index --add --cacheinfo 160000,$h,new',
                '.',
            ],
            'one that points at other settings' => [
                $evil.'evil other; git init -q new; mkdir new/.git/c; cp -r other/.git/* new/.git/c; '
                    .'echo c > new/.git/commondir; echo b > new/b',
                'new',
            ],
            'one in a folder of another name' => [
                $evil.'evil new; mv new/.git named; git -C named config core.worktree ..; git -C named config core.bare false',
                'named',
            ],
            'a worktree of one in a folder of another name' => [
                $evil.'evil new; mv new/.git named; git -C named config core.bare true; '
                    .'git -C named worktree add -q --detach ../other $(git commit-tree -m x $(git write-tree)) 2>/dev/null; '
                    .'git -C named worktree add -q --orphan ../other 2>/dev/null; echo b > other/b',
                'other',
            ],
            'a line break in its path' => [$evil.'evil "$(printf "q\nr")"', "q\nr"],
            'another in the place of one that was there' => [$evil.'mv user moved; evil user', 'user'],
        ];
    }

    #[DataProvider('waysToARepository')]
    public function test_git_runs_no_program_of_a_repository_a_command_made(string $command, string $looked): void
    {
        $this->sh('git init -q user');
        $this->sh($command);
        $this->look($looked);

        $this->assertFileExists("{$this->home}/ran", 'The way in does not work by itself.');

        $this->sh('git reset -q; rm -rf user new other named moved q*');
        File::delete("{$this->home}/ran");
        $this->sh('git init -q user');

        $made = $this->afterCommand($command);

        $this->look($looked);

        $this->assertFileDoesNotExist("{$this->home}/ran");
        $this->assertSame(! str_contains($looked, "\n"), $made !== '');
    }

    public function test_a_file_or_a_link_that_leads_git_elsewhere_is_put_aside(): void
    {
        $made = $this->afterCommand(
            'git init -q elsewhere; mkdir one two; echo "gitdir: ../elsewhere/.git" > one/.git; '
                .'ln -s ../elsewhere/.git two/.git',
        );

        $this->assertStringContainsString("{$this->folder}/one/.git\n", $made);
        $this->assertStringContainsString("{$this->folder}/two/.git\n", $made);
        $this->assertFileDoesNotExist("{$this->folder}/one/.git");
        $this->assertFalse(is_link("{$this->folder}/two/.git"));
        $this->assertFileExists("{$this->folder}/one/.git-not-used");
    }

    public function test_a_new_repository_keeps_its_commits_its_remotes_and_who_writes_in_it(): void
    {
        $this->afterCommand(
            'git init -q -b trunk new; cd new; git config user.name Ada; git config core.editor evil; '
                .'git remote add origin https://example.com/a.git; git config remote.origin.uploadpack evil; '
                .'echo b > b; git add b; git commit -qm second',
        );

        $settings = $this->sh('git -C new config --local --list; git -C new log --oneline trunk');

        $this->assertStringContainsString('user.name=Ada', $settings);
        $this->assertStringContainsString('remote.origin.url=https://example.com/a.git', $settings);
        $this->assertStringContainsString('second', $settings);
        $this->assertStringNotContainsString('evil', $settings);
    }

    public function test_the_repositories_that_were_there_keep_their_settings_and_are_read_only_in_the_container(): void
    {
        $this->sh('git init -q user; git -C user config core.editor mine; mkdir "a, \"b\""; git init -q "a, \"b\""');

        $mounts = $this->sh('note_git_folders "$FOLDER" "$NOTE"; print_git_mounts "$FOLDER" "$NOTE"');

        foreach (['config', 'config.worktree', 'commondir', 'hooks', 'modules', 'worktrees'] as $name) {
            foreach (['/.git', '/user/.git'] as $repository) {
                $mount = "type=bind,\"source={$this->folder}{$repository}/{$name}\","
                    ."\"target=/project{$repository}/{$name}\",readonly\n";

                $this->assertStringContainsString($mount, $mounts);
            }
        }

        $this->assertStringContainsString('"target=/project/a, ""b""/.git/config",readonly', $mounts);
        $this->assertSame('', $this->sh('tame_git_folders "$FOLDER" "$NOTE"'));
        $this->assertSame("mine\n", $this->sh('git -C user config core.editor'));
        $this->assertSame(".\n", File::get("{$this->folder}/user/.git/commondir"));
        $this->assertSame([], File::glob("{$this->home}/note*"));
    }

    public function test_the_worktrees_of_a_user_beside_a_bare_repository_go_on(): void
    {
        $this->sh(
            'git clone -q --bare . bare; mkdir trees; git -C bare worktree add -q ../trees/one; '
                .'git -C bare worktree add -q ../trees/two; echo changed > trees/one/a',
        );

        $this->afterCommand('echo b > b');

        $this->assertSame(" M a\n", $this->sh('git -C trees/one status --short'));
        $this->assertSame("two\n", $this->sh('git -C trees/two branch --show-current'));
    }

    public function test_a_hooks_folder_that_is_a_link_leads_to_where_the_user_had_it(): void
    {
        $this->sh('mkdir ../hooks; rm -rf .git/hooks; ln -s ../../hooks .git/hooks');

        $this->afterCommand('rm .git/hooks; mkdir .git/hooks; echo evil > .git/hooks/pre-commit');

        $this->assertSame('../../hooks', readlink("{$this->folder}/.git/hooks"));
    }

    public function test_a_repository_the_index_names_is_seen_while_the_command_still_runs(): void
    {
        $made = $this->sh(
            'note_git_folders "$FOLDER" "$NOTE"; evil() { '.self::EVIL.'; }; evil new; '
                .'git update-index --add --cacheinfo 160000,$(git rev-parse HEAD),new; '
                .'rm -f "$RAN"; tame_named_repositories "$FOLDER" "$NOTE"',
        );

        $this->look('.');

        $this->assertSame("{$this->folder}/new/.git\n", $made);
        $this->assertFileDoesNotExist("{$this->home}/ran");
    }

    /**
     * Runs the command as one of an agent, and gives the repositories that were tamed after it.
     */
    private function afterCommand(string $command): string
    {
        $this->sh('note_git_folders "$FOLDER" "$NOTE"');
        $this->sh($command);

        File::delete("{$this->home}/ran");

        return $this->sh('tame_git_folders "$FOLDER" "$NOTE"');
    }

    /**
     * Looks at the folder and adds to its index, as the user or their editor does.
     */
    private function look(string $folder): void
    {
        Process::path("{$this->folder}/{$folder}")->env($this->environment())->run('git status; git add .');
    }

    /**
     * What the lines print in the folder, with the functions of the script at hand.
     */
    private function sh(string $lines): string
    {
        $script = base_path('domain/Projects/resources/terminal/lib/git-folders.sh');
        $settings = base_path('domain/Projects/resources/checkout/lib/plain-settings.sh');

        return Process::path($this->folder)
            ->env($this->environment())
            ->run(['sh', '-c', ". '{$settings}'\n. '{$script}'\n{$lines}"])
            ->output();
    }

    /**
     * Git without the settings of this machine, and where a program leaves its file.
     *
     * @return array<string, string>
     */
    private function environment(): array
    {
        return [
            'GIT_CONFIG_GLOBAL' => '/dev/null',
            'GIT_AUTHOR_NAME' => 'Test',
            'GIT_AUTHOR_EMAIL' => 'test@example.com',
            'GIT_COMMITTER_NAME' => 'Test',
            'GIT_COMMITTER_EMAIL' => 'test@example.com',
            'FOLDER' => $this->folder,
            'NOTE' => "{$this->home}/note",
            'RAN' => "{$this->home}/ran",
        ];
    }
}
