<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Illuminate\Process\Pool;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The checkout script for real on a repository in a temporary folder: each agent gets Git settings of its own, which start
 * no program another agent named.
 */
#[TestSubject('domain/Projects/resources/checkout/lib/git-settings.sh')]
final class GitSettingsScriptTest extends EngineTestCase
{
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/git-settings-'.Str::random(8);

        File::ensureDirectoryExists($this->folder);

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->folder));

        $this->sh('git init -q -b main .; git config user.name Ada; git config user.email ada@example.com; '
            .'echo one > file; git add file; git commit -qm one; '
            .'git remote add origin https://git.example/atlas.git; '
            .'printf "#!/bin/sh\necho ran >> %s\ncat\n" "$PWD/ran" > named; chmod +x named; '
            .'git config core.fsmonitor "$PWD/named"; git config filter.kept.clean "$PWD/named"; '
            .'git config core.hooksPath "$PWD"; cp named post-commit; echo "* filter=kept" > .gitattributes; rm -f ran');
    }

    public function test_an_agent_starts_with_the_plain_settings_and_the_repository_keeps_what_it_had(): void
    {
        $before = File::get("{$this->folder}/.git/config");

        $this->assertStringContainsString('settings-ready', $this->layOut('c1'));

        $settings = $this->settingsOf('c1');

        $this->assertStringContainsString("remote.origin.url=https://git.example/atlas.git\n", $settings);
        $this->assertStringContainsString("user.name=Ada\n", $settings);
        $this->assertStringNotContainsString('named', $settings);
        $this->assertSame($before, File::get("{$this->folder}/.git/config"));
        $this->assertSame("{$this->folder}/.git", trim($this->sh('git rev-parse --git-common-dir')));
    }

    public function test_copies_that_are_laid_out_at_the_same_moment_leave_each_others_files_alone(): void
    {
        $this->layOut('c1');

        // What Git leaves beside a file for as long as it writes in it, here for two other copies.
        File::put("{$this->folder}/.git/journal/shared/config.new.lock", '');
        File::put("{$this->folder}/.git/journal/agents/c1/config.lock", '');

        $laidOut = Process::pool(function (Pool $pool): void {
            foreach (['c2', 'c3', 'c4', 'c5'] as $checkoutId) {
                $pool->as($checkoutId)->env($this->environmentOf($checkoutId))->command($this->script());
            }
        })->start()->wait();

        foreach (['c2', 'c3', 'c4', 'c5'] as $checkoutId) {
            $this->assertStringContainsString('settings-ready', $laidOut[$checkoutId]->output(), $laidOut[$checkoutId]->errorOutput());
            $this->assertStringContainsString("user.name=Ada\n", $this->settingsOf($checkoutId));
        }

        $this->assertSame([], File::glob("{$this->folder}/.git/journal/{shared,agents/*}/config.??????", GLOB_BRACE));
    }

    public function test_git_starts_nothing_another_agent_named_and_both_see_each_commit(): void
    {
        $this->layOut('c1');
        $this->standIn('c1');

        $this->sh('echo two > file; git status; git diff; git commit -qam two; git config core.pager cat');

        $this->assertFileDoesNotExist("{$this->folder}/ran");

        $commit = trim($this->sh('git rev-parse HEAD'));

        $this->standOutside();

        $this->assertSame($commit, trim($this->sh('git rev-parse main')));
        $this->assertStringNotContainsString('pager', $this->sh('git config --list'));
    }

    public function test_settings_that_stood_there_before_the_agent_came_are_put_away_and_its_own_are_kept(): void
    {
        $settings = "{$this->folder}/.git/journal/agents/c1/config";

        $this->layOut('c1');

        File::put($settings, "[core]\n\tpager = named\n");

        $this->layOut('c1', isNew: false);

        $this->assertStringContainsString('named', File::get($settings));

        $this->layOut('c1');

        $this->assertStringNotContainsString('named', File::get($settings));
    }

    public function test_the_settings_of_an_agent_that_left_go_after_a_day(): void
    {
        $this->layOut('gone');
        $this->layOut('new');
        $this->layOut('here');

        foreach (['gone', 'here'] as $name) {
            touch("{$this->folder}/.git/journal/agents/{$name}", time() - 3 * 86_400);
        }

        $this->layOut('c1', others: ['here']);

        $left = array_map(basename(...), File::directories("{$this->folder}/.git/journal/agents"));

        $this->assertEqualsCanonicalizing(['c1', 'here', 'new'], $left);
    }

    public function test_where_one_agent_cut_the_history_off_the_others_know_it_too(): void
    {
        $commit = trim($this->sh('git -c core.fsmonitor=false rev-parse HEAD'));
        $boundary = "{$this->folder}/.git/journal/agents/c1/shallow";

        $this->layOut('c1');

        File::delete($boundary);
        File::put($boundary, "{$commit}\n");

        $this->layOut('c2');

        $this->assertSame("{$commit}\n", File::get("{$this->folder}/.git/shallow"));
        $this->assertSame('../shallow', readlink($boundary));
    }

    public function test_a_folder_without_a_repository_gets_none(): void
    {
        File::deleteDirectory("{$this->folder}/.git");

        $this->assertSame('', $this->layOut('c1'));
        $this->assertDirectoryDoesNotExist("{$this->folder}/.git");
    }

    /**
     * What the script prints when it lays out the settings of the checkout.
     *
     * @param  string  $checkoutId
     * @param  bool  $isNew
     * @param  list<string>  $others
     * @return string
     */
    private function layOut(string $checkoutId, bool $isNew = true, array $others = []): string
    {
        return Process::env($this->environmentOf($checkoutId, $isNew, $others))->run($this->script())->throw()->output();
    }

    /**
     * What the script is given for the settings of the checkout.
     *
     * @param  string  $checkoutId
     * @param  bool  $isNew
     * @param  list<string>  $others
     * @return array<string, string>
     */
    private function environmentOf(string $checkoutId, bool $isNew = true, array $others = []): array
    {
        return [
            'MODE' => 'settings',
            'SOURCE' => $this->folder,
            'CHECKOUT' => $checkoutId,
            'CHECKOUTS' => implode("\n", [$checkoutId, ...$others]),
            'IS_NEW' => $isNew ? 'yes' : 'no',
            'AGENT_OWNER' => posix_getuid().':'.posix_getgid(),
        ];
    }

    /**
     * The command that runs the script.
     *
     * @return list<string>
     */
    private function script(): array
    {
        return ['sh', base_path('domain/Projects/resources/checkout/prepare.sh')];
    }

    /**
     * Shows Git the settings of the checkout as its container does, with links in place of the mounts.
     */
    private function standIn(string $checkoutId): void
    {
        $this->sh("cp -R .git/journal/agents/{$checkoutId} .git/own; rmdir .git/own/objects .git/own/worktrees; "
            .'ln -s ../objects ../worktrees .git/own/; echo own > .git/commondir');
    }

    /**
     * Shows Git the repository as it is without a container.
     */
    private function standOutside(): void
    {
        File::put("{$this->folder}/.git/commondir", ".\n");
    }

    /**
     * Each setting of the checkout on a line of its own.
     */
    private function settingsOf(string $checkoutId): string
    {
        return $this->sh("git config --file .git/journal/agents/{$checkoutId}/config --list");
    }

    /**
     * What the lines print in the folder, without the Git settings of this machine.
     */
    private function sh(string $lines): string
    {
        return Process::path($this->folder)
            ->env([
                'GIT_CONFIG_GLOBAL' => '/dev/null',
                'GIT_CONFIG_SYSTEM' => '/dev/null',
            ])
            ->run(['sh', '-c', $lines])
            ->output();
    }
}
