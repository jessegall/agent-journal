<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Unit;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use Domain\Core\Agents\Support\FolderReach;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(FolderReach::class)]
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

    #[DataProvider('allowedLines')]
    public function test_paths_inside_the_folder_or_in_shared_places_pass(string $command): void
    {
        $this->assertSame([], $this->outsideOf($command));
    }

    /**
     * @param  string  $currentFolder
     * @param  string|null  $startFolder
     * @param  string  $folder
     */
    #[TestWith([self::FOLDER.'/domain/Plugins', '/Users/ada/project', self::FOLDER])]
    #[TestWith([self::FOLDER, null, self::FOLDER])]
    #[TestWith(['/Users/ada/project/src', '/Users/ada/project', '/Users/ada/project'])]
    #[TestWith(['/Users/ada/project-two', '/Users/ada/project', '/Users/ada/project-two'])]
    #[TestWith(['/Users/ada/project', null, '/Users/ada/project'])]
    public function test_a_shell_that_went_into_a_folder_of_its_own_keeps_the_whole(
        string $currentFolder,
        string|null $startFolder,
        string $folder,
    ): void {
        $reach = FolderReach::from($currentFolder, startFolder: Option::fromValue($startFolder));
        $back = $this->app->make(ShellLineReader::class)->read("cd {$folder}", ShellDialect::Bash);

        $this->assertSame($folder, $reach->folder);
        $this->assertSame([], $reach->outsideOf($back, self::readsNothing(...)));
    }

    public function test_a_way_up_is_read_from_where_the_shell_stands(): void
    {
        $reach = FolderReach::from(self::FOLDER.'/domain/Plugins');
        $read = fn (string $command): array => $reach->outsideOf(
            $this->app->make(ShellLineReader::class)->read($command, ShellDialect::Bash),
            self::readsNothing(...),
        );

        $this->assertSame([], $read('cd ../..'));
        $this->assertSame(['../../..'], $read('cd ../../..'));
    }

    /**
     * @param  string  $command
     * @param  list<string>  $outside
     */
    #[TestWith(['cat /Users/ada/plans/day.md', []])]
    #[TestWith(['cat /Users/ada/plans/day.md /Users/ada/notes.md', ['/Users/ada/notes.md']])]
    #[TestWith(['cd ~/plans && cat week.md', []])]
    #[TestWith(['cd ~/plans && cat closed.md', ['closed.md']])]
    #[TestWith(['cd ~/plans && grep foo --file=closed.md', ['--file=closed.md']])]
    #[TestWith(['cd ~/plans && cat ../notes.md', ['../notes.md']])]
    public function test_what_the_subagent_may_read_outside_is_left_out(string $command, array $outside): void
    {
        $isReadable = static fn (string $path): bool => FolderReach::contains('/Users/ada/plans', $path)
            && ! str_ends_with($path, 'closed.md');

        $line = $this->app->make(ShellLineReader::class)->read($command, ShellDialect::Bash);

        $this->assertSame($outside, FolderReach::from(self::FOLDER)->outsideOf($line, $isReadable));
    }

    /**
     * A subagent that may read nothing outside its folder.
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
        $line = $this->app->make(ShellLineReader::class)->read($command, ShellDialect::Bash);

        $caches = $this->app->make(AccountProviderRegistry::class)->homeCacheFolders();

        return new FolderReach(self::FOLDER, self::FOLDER, $caches)->outsideOf($line, self::readsNothing(...));
    }
}
