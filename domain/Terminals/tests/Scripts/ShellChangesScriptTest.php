<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

/**
 * Runs the script that finds what a shell command changed on a repository of its own, with a stand-in for curl that
 * keeps what would be sent.
 */
#[CoversNothing]
#[ScriptTest('domain/Terminals/resources/terminal/shell-changes.sh')]
final class ShellChangesScriptTest extends EngineTestCase
{
    private const string CURL = <<<'SH'
        #!/bin/sh
        while [ $# -gt 0 ]; do
            case "$1" in --data-binary) cat "${2#@}" >> "$SENT"; echo >> "$SENT" ;; esac
            shift
        done
        SH;

    private string $home;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->home = sys_get_temp_dir().'/shell-changes-'.Str::random(8);

        foreach (['bin', 'server', 'project'] as $folder) {
            File::ensureDirectoryExists("{$this->home}/{$folder}");
        }

        File::put("{$this->home}/bin/curl", self::CURL);
        File::chmod("{$this->home}/bin/curl", 0755);
        File::put("{$this->home}/server/origin", "http://journal.test\n");
        File::put("{$this->home}/project/kept.txt", "one\ntwo\n");
        File::put("{$this->home}/project/old.txt", "old\n");
        File::put("{$this->home}/project/.gitignore", "*.log\nwork\n");

        $this->git('init -q .');
        $this->git('add -A');
        $this->git('commit -qm first');
        $this->git('worktree add -q work -b other');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->home);

        parent::tearDown();
    }

    public function test_what_a_command_changed_made_and_deleted_is_reported_and_nothing_else(): void
    {
        $this->step('before', 'call-1');

        File::append("{$this->home}/project/kept.txt", "three\n");
        File::put("{$this->home}/project/a new one.txt", "new\n");
        File::put("{$this->home}/project/noise.log", "noise\n");
        File::delete("{$this->home}/project/old.txt");

        $this->step('after', 'call-1');

        $report = $this->sent()[0];

        $this->assertSame('call-1', $report['call']);
        $this->assertSame([
            ['a new one.txt', 'create', 1, 0],
            ['kept.txt', 'update', 1, 0],
            ['old.txt', 'delete', 0, 1],
        ], array_map(
            static fn (array $change): array => [
                $change['path'],
                $change['type'],
                $change['added'],
                $change['removed'],
            ],
            $report['changes'],
        ));
        $this->assertSame(['type' => 'add', 'text' => 'three'], $report['changes'][1]['entries'][2]);
        $this->assertStringNotContainsString('A  ', $this->git('status --short'));
        $this->assertSame([], File::glob("{$this->home}/server/shell-changes/{call-*,turn}", GLOB_BRACE));
    }

    public function test_no_program_the_settings_of_the_folder_name_is_started(): void
    {
        $ran = "{$this->home}/ran";

        $this->git('init -q nested');
        $this->git('-C nested commit -q --allow-empty -m nested');
        File::put("{$this->home}/project/.gitmodules", "[submodule \"n\"]\n\tpath = nested\n\tignore = none\n");
        File::put("{$this->home}/project/.gitattributes", "* filter=x diff=x\n");
        $this->git('add -A');

        foreach (['core.fsmonitor', '-C nested config core.fsmonitor', 'filter.x.clean', 'diff.x.textconv'] as $name) {
            $setting = str_starts_with($name, '-C') ? $name : "config {$name}";

            $this->git("{$setting} 'touch {$ran}; cat #'");
        }

        File::delete($ran);

        $this->step('before', 'call-1');
        File::append("{$this->home}/project/kept.txt", "three\n");
        $this->step('after', 'call-1');

        $this->assertFileDoesNotExist($ran);
        $this->assertSame(['kept.txt'], array_column($this->sent()[0]['changes'], 'path'));
    }

    public function test_a_worktree_the_line_names_is_looked_at_and_a_command_that_changed_nothing_reports_nothing(): void
    {
        $this->step('before', 'call-1', 'cd work && sed -i s/one/ONE/ kept.txt');
        File::put("{$this->home}/project/work/kept.txt", "ONE\ntwo\n");
        $this->step('after', 'call-1');

        $this->step('before', 'call-2', 'ls');
        $this->step('after', 'call-2');

        $this->assertCount(1, $this->sent());
        $this->assertSame(['work/kept.txt'], array_column($this->sent()[0]['changes'], 'path'));
    }

    public function test_two_commands_at_once_report_a_change_once(): void
    {
        $this->step('before', 'call-1');
        $this->step('before', 'call-2');
        File::append("{$this->home}/project/kept.txt", "three\n");
        $this->step('after', 'call-1');

        // The later state is told from the earlier one by its time.
        touch(File::glob("{$this->home}/server/shell-changes/kept-*/tree")[0], time() + 5);

        $this->step('after', 'call-2');

        $this->assertCount(1, $this->sent());
    }

    public function test_only_the_first_command_waits_for_a_look_at_the_files(): void
    {
        File::put("{$this->home}/bin/git", "#!/bin/sh\necho \"$*\" >> '{$this->home}/looks'\nexec /usr/bin/git \"$@\"\n");
        File::chmod("{$this->home}/bin/git", 0755);

        $this->step('before', 'call-1');

        $this->assertStringContainsString('write-tree', File::get("{$this->home}/looks"));

        $this->step('after', 'call-1');
        File::delete("{$this->home}/looks");
        $this->step('before', 'call-2');

        $this->assertStringNotContainsString('write-tree', File::get("{$this->home}/looks"));

        File::append("{$this->home}/project/kept.txt", "three\n");
        $this->step('after', 'call-2');

        $this->assertSame(['kept.txt'], array_column($this->sent()[0]['changes'], 'path'));
    }

    public function test_what_somebody_else_changed_between_two_commands_is_not_of_the_second(): void
    {
        File::ensureDirectoryExists("{$this->home}/project/docs");
        File::put("{$this->home}/project/docs/old.txt", "old\n");

        $this->step('before', 'call-1');
        $this->step('after', 'call-1');

        File::put("{$this->home}/project/mine.txt", "mine\n");
        File::delete("{$this->home}/project/docs/old.txt");

        $this->step('before', 'call-2');
        File::ensureDirectoryExists("{$this->home}/project/made");
        File::put("{$this->home}/project/made/kept.txt", "new\n");
        $this->step('after', 'call-2');

        $this->assertSame(['made/kept.txt'], array_column($this->sent()[0]['changes'], 'path'));
    }

    public function test_a_file_with_an_old_time_and_a_folder_that_is_gone_count_too(): void
    {
        File::ensureDirectoryExists("{$this->home}/project/gone/deep");
        File::put("{$this->home}/project/gone/deep/one.txt", "one\n");

        $this->step('before', 'call-1');
        $this->step('after', 'call-1');
        $this->step('before', 'call-2');

        File::put("{$this->home}/project/unpacked.txt", "old\n");
        touch("{$this->home}/project/unpacked.txt", time() - 86_400);
        File::deleteDirectory("{$this->home}/project/gone");

        $this->step('after', 'call-2');

        $changes = $this->sent()[0]['changes'];

        $this->assertSame(['gone/deep/one.txt', 'unpacked.txt'], array_column($changes, 'path'));
        $this->assertSame(['delete', 'create'], array_column($changes, 'type'));
    }

    public function test_an_edit_of_the_agent_itself_is_not_shown_again_with_the_next_command(): void
    {
        $this->step('before', 'call-1');
        $this->step('after', 'call-1');

        File::append("{$this->home}/project/kept.txt", "edited\n");
        $this->step('renew', 'call-2');
        $this->step('before', 'call-3');
        File::append("{$this->home}/project/kept.txt", "formatted\n");
        $this->step('after', 'call-3');

        $added = array_filter($this->sent()[0]['changes'][0]['entries'], static fn (array $line): bool => $line['type'] === 'add');

        $this->assertSame(['formatted'], array_column($added, 'text'));
    }

    /**
     * @param  string  $step
     * @param  string  $call
     * @param  string  $line
     * @return void
     */
    private function step(string $step, string $call, string $line = 'true'): void
    {
        $payload = "{$this->home}/payload.json";

        File::put($payload, json_encode([
            'tool_use_id' => $call,
            'cwd' => "{$this->home}/project",
            'tool_input' => ['command' => $line],
        ], JSON_THROW_ON_ERROR));

        $result = Process::env([
            'PATH' => "{$this->home}/bin:".getenv('PATH'),
            'SENT' => "{$this->home}/sent",
            'JOURNAL_BUNDLE' => resource_path('terminal'),
            'JOURNAL_SERVER_FOLDER' => "{$this->home}/server",
            'JOURNAL_PROJECT_ROOT' => "{$this->home}/project",
            'JOURNAL_TOKEN' => 'token',
        ])->run(['sh', dirname(__DIR__, 2).'/resources/terminal/shell-changes.sh', $step, in_array($step, ['before', 'renew'], true)
            ? $payload
            : $call]);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
    }

    /**
     * What was sent to the journal, a report at a time.
     *
     * @return list<array<string, mixed>>
     */
    private function sent(): array
    {
        if (File::missing("{$this->home}/sent")) {
            return [];
        }

        $reports = preg_split('/\n(?=\{\n)/', trim(File::get("{$this->home}/sent")));

        return array_map(
            static fn (string $report): array => json_decode($report, true, flags: JSON_THROW_ON_ERROR),
            array_values(array_filter((array) $reports)),
        );
    }

    /**
     * @param  string  $arguments
     * @return string
     */
    private function git(string $arguments): string
    {
        $line = "git -c user.name=Ada -c user.email=ada@example.com {$arguments}";

        return Process::path("{$this->home}/project")->run($line)->throw()->output();
    }
}
