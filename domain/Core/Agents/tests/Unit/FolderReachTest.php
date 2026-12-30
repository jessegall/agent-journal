<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Unit;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\PrivatePathRule;
use App\Engine\Shell\Contracts\ShellLineReader;
use Domain\Core\Agents\Support\FolderReach;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FolderReach::class)]
final class FolderReachTest extends EngineTestCase
{
    private const string FOLDER = '/Users/ada/.local/share/journal/worktrees/ada-builder/project';

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function lines(): array
    {
        return [
            'a search from the home folder' => ['rg -ni "approval" /Users/ada', ['/Users/ada']],
            'a search from home by tilde' => ['rg --files ~', ['~']],
            'a search from the root' => ['find / -name "*.php"', ['/']],
            'a step out of the folder' => ['cat ../../other/secret.txt', ['../../other/secret.txt']],
            'a cd into another project' => ['cd /Users/ada/projects/other && ls', ['/Users/ada/projects/other']],
            'an option that names a folder outside' => [
                'rg --cwd=/Users/ada/projects foo',
                ['--cwd=/Users/ada/projects'],
            ],
            'a redirect outside' => ['echo hi > /Users/ada/notes.txt', ['/Users/ada/notes.txt']],
            'a search from the root for a text' => ['grep -rn foo /', ['/']],
            'a search from the root behind another program' => ['time find / -name "*.php"', ['/']],
            'a search outside for a text known when it runs' => ['grep "$text" /Users/ada', ['/Users/ada']],
            'a file with the texts to look for' => ['grep -f /Users/ada/texts.txt app', ['/Users/ada/texts.txt']],
            'a step out after a cd that is not far enough' => ['cd app && cat ../../notes.txt', ['../../notes.txt']],
            'a step out after a cd between parentheses' => [
                '(cd app/Engine && ls); cat ../notes.txt',
                ['../notes.txt'],
            ],
            'a step out after a cd inside another command' => [
                'echo $(cd app; ls) && cat ../notes.txt',
                ['../notes.txt'],
            ],
            'a step out after a cd home' => ['cd ~/.codex && cat ../notes.txt', ['../notes.txt']],
            'a folder outside in a variable' => ['V=/Users/ada/other; cat $V/a.txt', ['/Users/ada/other/a.txt']],
            'a path made of two variables' => ['A=/Users; B=ada; cat "${A}/$B/a.txt"', ['/Users/ada/a.txt']],
            'an exported variable' => ['export V=/Users/ada/other && ls $V', ['/Users/ada/other']],
            'a cd to a variable' => ['V=/Users/ada; cd $V && ls', ['/Users/ada']],
            'files in one variable' => ['F="app /Users/ada/a.txt"; cat $F', ['/Users/ada/a.txt']],
            'the variable of the home folder' => ['cat $HOME/a.txt', ['~/a.txt']],
            'a way up from the current folder' => ['cat "$PWD/../a.txt"', ['./../a.txt']],
            'a redirect to a variable' => ['V=/Users/ada; echo hi > $V/a.txt', ['/Users/ada/a.txt']],
            'a loop over a file outside' => ['for f in /Users/ada/a.txt app; do cat $f; done', ['/Users/ada/a.txt']],
            'a loop in a folder outside' => ['D=/Users/ada/b; for f in 1 2; do cat $D/$f; done', ['/Users/ada/b']],
            'a condition on a file outside' => ['if [ -f ~/a.txt ]; then cat ~/a.txt; fi', ['~/a.txt']],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function allowedLines(): array
    {
        return [
            'a temporary file of its chat' => ['cat /Users/ada/.local/share/journal/tmp/28s25ysnqt/found.txt'],
            'a search inside the folder' => ['rg -n "foo" app domain'],
            'a full path inside the folder' => ['cat '.self::FOLDER.'/AGENTS.md'],
            'a pattern that looks like a path' => ['rg -n "/hooks/journal/terminal-wake" domain'],
            'a temporary file' => ['sort /private/tmp/claude-501/out.txt > /tmp/sorted.txt'],
            'a tool cache in the home folder' => ['ls ~/.codex/sessions'],
            'another driver cache in the home folder' => ['ls ~/.claude/projects'],
            'a program by its full path' => ['/usr/bin/env php -v'],
            'a slash to look for' => ['git status --short | grep -v /'],
            'a slash to look for behind another program' => ['ls app | xargs grep -c -A 3 /'],
            'a slash as separator' => ['echo a/b | cut -d / -f 1 | tr / _ | sort --field-separator=/'],
            'a path to look for' => ['grep -rn "../../Users/ada" app'],
            'a step up after a cd in the line' => ['cd resources/js/chat && sed -n 1,5p ../deletion/DeleteDialog.vue'],
            'a step up after two' => ['cd app; cd -P Engine && ls ../../domain'],
            'a step up between parentheses' => ['(cd app/Engine && ls ../Http)'],
            'a folder inside in a variable' => ['V='.self::FOLDER.'/app; cat $V/a.php'],
            'a variable that got a value inside after one outside' => ['V=/Users/ada; V=app; cat $V/a.php'],
            'a variable that got a value the line does not say' => ['V=/usr; V=$(git rev-parse HEAD); git show $V'],
            'a value for one command alone' => ['V=app; V=domain ls $V/Engine'],
            'a loop inside the folder' => ['for f in $(git ls-files app); do wc -l "$f"; done'],
            'a loop with a pattern of awk' => ["for f in app; do awk '\$1 ~ /hooks/ { print }' \$f/a.txt; done"],
            'a loop over temporary files' => ['for f in /tmp/a /private/tmp/b; do cat $f; done'],
        ];
    }

    /**
     * @param  string  $command
     * @param  list<string>  $outside
     */
    #[DataProvider('lines')]
    public function test_a_path_outside_the_folder_is_found(string $command, array $outside): void
    {
        $this->assertSame($outside, $this->outsideOf($command));
    }

    public function test_a_colon_ends_a_path_and_a_step_up_behind_it_still_counts(): void
    {
        $apart = $this->outsideOf('for a in b; do echo ~/a.txt:~/b.txt; done');
        $up = self::FOLDER.'/x:/../../../../../../../.ssh/id_rsa';

        $this->assertSame(['~/a.txt', '~/b.txt'], $apart);
        $this->assertSame([$up], $this->outsideOf("for a in b; do echo {$up}; done"));
    }

    #[TestWith(['rm -rf /srv/a'])]
    #[TestWith(['cat ~/.ſſh/id_rſa'])]
    #[TestWith(['rm -rf /VOLUMES/Backup/a'])]
    #[TestWith(['rm -rf /mnt/c/Users/ada/a'])]
    #[TestWith(['rm -rf /bin/../Volumes/Backup/a'])]
    #[TestWith(['for a in b; do cat /users/ADA/.ſſh/config; done'])]
    public function test_another_spelling_of_a_path_outside_is_outside(string $command): void
    {
        $this->assertNotSame([], $this->outsideOf($command));
    }

    #[DataProvider('allowedLines')]
    public function test_paths_inside_the_folder_or_in_shared_places_pass(string $command): void
    {
        $this->assertSame([], $this->outsideOf($command));
    }

    /**
     * @param  string  $currentFolder
     * @param  string|null  $workFolder
     * @param  string  $folder
     */
    #[TestWith([self::FOLDER, null, self::FOLDER])]
    #[TestWith(['/Users/ada/project', null, '/Users/ada/project'])]
    #[TestWith([self::FOLDER.'/domain/Plugins', self::FOLDER, self::FOLDER])]
    #[TestWith(['/Users/ada/project/src', '/Users/ada/project', '/Users/ada/project'])]
    #[TestWith(['/Users/ada/project-two', '/Users/ada/project', '/Users/ada/project'])]
    public function test_a_shell_that_went_into_a_folder_of_its_own_keeps_the_whole(
        string $currentFolder,
        string|null $workFolder,
        string $folder,
    ): void {
        $reach = FolderReach::from($currentFolder, workFolder: Option::fromValue($workFolder));
        $back = $this->app->make(ShellLineReader::class)->read("cd {$folder}");

        $this->assertSame($folder, $reach->folder);
        $this->assertSame([], $reach->outsideOf($back, self::readsNothing(...), self::readsNothing(...)));
    }

    public function test_a_way_up_is_read_from_where_the_shell_stands(): void
    {
        $reach = FolderReach::from(self::FOLDER.'/domain/Plugins', workFolder: new Some(self::FOLDER));

        $read = fn (string $command): array => $reach->outsideOf(
            $this->app->make(ShellLineReader::class)->read($command),
            self::readsNothing(...),
            self::readsNothing(...),
        );

        $this->assertSame([], $read('cd ../..'));
        $this->assertSame(['../../..'], $read('cd ../../..'));
    }

    /**
     * @param  string  $command
     * @param  list<string>  $outside
     */
    #[TestWith(['cd ~/plans && cat week.md', []])]
    #[TestWith(['cat /Users/ada/plans/day.md', []])]
    #[TestWith(['cd ~/plans && cat closed.md', ['closed.md']])]
    #[TestWith(['cd ~/plans && cat ../notes.md', ['../notes.md']])]
    #[TestWith(['cd ~/plans && grep foo --file=closed.md', ['--file=closed.md']])]
    #[TestWith(['cat /Users/ada/plans/day.md /Users/ada/notes.md', ['/Users/ada/notes.md']])]
    public function test_what_the_child_may_read_outside_is_left_out(string $command, array $outside): void
    {
        $isReadable = static fn (string $path): bool => FolderReach::contains('/Users/ada/plans', $path)
            && ! str_ends_with($path, 'closed.md');

        $line = $this->app->make(ShellLineReader::class)->read($command);

        $found = FolderReach::from(self::FOLDER)->outsideOf($line, $isReadable, self::readsNothing(...));

        $this->assertSame($outside, $found);
    }

    /**
     * @param  string  $command
     */
    #[TestWith(['cat ~ada/.ssh/config'])]
    #[TestWith(['cd ~/other && cat .env'])]
    #[TestWith(['cd ~ && cat .ssh/config'])]
    #[TestWith(['cat ~/{.ssh/config,a.md}'])]
    #[TestWith(['pushd ~ && cat .ssh/config'])]
    #[TestWith(['cat ~/.config/gh/hosts.yml'])]
    #[TestWith(['cat /users/ada/.ssh/config'])]
    #[TestWith(['cat /./Users/ada/.ssh/config'])]
    #[TestWith(['cat ~/.claude/.credentials.json'])]
    #[TestWith(['cd ~/.config && cat gh/hosts.yml'])]
    #[TestWith(['git -C ~ diff --no-index /dev/null .ssh/config'])]
    public function test_a_private_file_stays_closed_however_it_is_reached(string $command): void
    {
        $private = $this->app->make(PrivatePathRule::class);
        $reach = $this->reachWithCaches();
        $line = $this->app->make(ShellLineReader::class)->read($command);
        $outside = $reach->outsideOf($line, self::readsNothing(...), $private->matches(...), true);

        $this->assertTrue(array_any($outside, $private->matches(...)), $command);
    }

    /**
     * @param  string  $command
     */
    #[TestWith(['rg KEY ~ -g .env'])]
    #[TestWith(['grep -r PRIVATE ~'])]
    #[TestWith(['rg --hidden KEY ~'])]
    #[TestWith(['diff -r ~ /tmp/empty'])]
    #[TestWith(['grep -r token ~/.config'])]
    #[TestWith(['cd ~ && grep -r KEY projects'])]
    #[TestWith(["find ~ -name '*.txt' | xargs cat"])]
    #[TestWith(['find ~ -name id_rsa -exec cat {} +'])]
    public function test_a_whole_folder_outside_is_not_searched(string $command): void
    {
        $line = $this->app->make(ShellLineReader::class)->read($command);

        $this->assertNotSame([], $this->reachWithCaches()->walkedOutside($line, self::readsNothing(...), true));
    }

    /**
     * @param  string  $command
     */
    #[TestWith(['cat .env'])]
    #[TestWith(['ls ~/other'])]
    #[TestWith(['rg KEY ~/other'])]
    #[TestWith(['grep -rn foo .'])]
    #[TestWith(['git -C app log'])]
    #[TestWith(['cat ~/other/README.md'])]
    #[TestWith(['cat config/{app,auth}.php'])]
    #[TestWith(['cd ~/other && cat README.md'])]
    #[TestWith(['grep -rn foo src 2>/dev/null'])]
    #[TestWith(["find . -name '*.php' -exec grep -n x {} +"])]
    public function test_ordinary_reading_stays_open(string $command): void
    {
        $private = $this->app->make(PrivatePathRule::class);
        $reach = $this->reachWithCaches();
        $line = $this->app->make(ShellLineReader::class)->read($command);
        $outside = $reach->outsideOf($line, self::readsNothing(...), $private->matches(...), true);

        $this->assertFalse(array_any($outside, $private->matches(...)), $command);
        $this->assertSame([], $reach->walkedOutside($line, self::readsNothing(...), true), $command);
    }

    /**
     * The reach of a child agent whose tools keep their caches in its home folder.
     */
    private function reachWithCaches(): FolderReach
    {
        $driverCaches = $this->app->make(AccountProviderRegistry::class)->homeCacheFolders();

        return new FolderReach(self::FOLDER, self::FOLDER, $driverCaches);
    }

    /**
     * A child agent that may read nothing outside its folder.
     */
    private static function readsNothing(): bool
    {
        return false;
    }

    /**
     * @param  string  $command
     * @return list<string>
     */
    private function outsideOf(string $command): array
    {
        $line = $this->app->make(ShellLineReader::class)->read($command);

        $driverCaches = $this->app->make(AccountProviderRegistry::class)->homeCacheFolders();

        return new FolderReach(self::FOLDER, self::FOLDER, $driverCaches)
            ->outsideOf($line, self::readsNothing(...), self::readsNothing(...));
    }
}
