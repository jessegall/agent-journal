<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Runs the script that reports what a shell line changed in the files it names. A stand-in for curl keeps what would be
 * sent and answers with the statuses in the file "answers", one for each try; one for sleep waits for nothing.
 */
#[CoversNothing]
#[TestSubject('app/Drivers/resources/journal-file-report.sh')]
final class JournalFileReportScriptTest extends EngineTestCase
{
    private const string CURL = <<<'SH'
        #!/bin/sh
        cat > /dev/null
        while [ $# -gt 0 ]; do
            case "$1" in --data-binary) cat "${2#@}" >> "$SENT" ;; esac
            shift
        done
        status=204
        if [ -s "$ANSWERS" ]; then read -r status < "$ANSWERS"; sed 1d "$ANSWERS" > "$ANSWERS.next"; mv "$ANSWERS.next" "$ANSWERS"; fi
        printf '%s' "$status"
        SH;

    private string $home;

    private string $project;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $home = sys_get_temp_dir().'/file-report-'.Str::random(8);

        foreach (['bin', 'server', 'project', 'kept'] as $folder) {
            File::ensureDirectoryExists("{$home}/{$folder}");
        }

        $this->home = (string) realpath($home);
        $this->project = "{$this->home}/project";

        File::put("{$this->home}/bin/curl", self::CURL);
        File::chmod("{$this->home}/bin/curl", 0755);
        File::put("{$this->home}/bin/sleep", "#!/bin/sh\n");
        File::chmod("{$this->home}/bin/sleep", 0755);
        File::put("{$this->home}/server/origin", "http://journal.test\n");
        File::put("{$this->project}/kept.txt", "one\n");
        File::put("{$this->project}/.gitignore", "*.log\nwork\n");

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

    public function test_what_changed_was_made_or_deleted_is_reported_with_both_texts_and_the_rest_is_not(): void
    {
        File::put("{$this->project}/kept.txt", "one\ntwo\n");
        File::put("{$this->project}/a new one.txt", "new\n");
        File::put("{$this->project}/same.txt", "same\n");

        $this->report([
            "{$this->project}/kept.txt" => "one\n",
            "{$this->project}/a new one.txt" => null,
            "{$this->project}/gone.txt" => "old\n",
            "{$this->project}/same.txt" => "same\n",
            "{$this->project}/s/a/b" => null,
        ]);

        $this->assertSame([[
            'id' => 'call-1',
            'folder' => $this->project,
            'call' => 'call-1',
            'files' => [
                ['path' => 'kept.txt', 'type' => 'update', 'before' => "one\n", 'after' => "one\ntwo\n"],
                ['path' => 'a new one.txt', 'type' => 'create', 'before' => '', 'after' => "new\n"],
                ['path' => 'gone.txt', 'type' => 'delete', 'before' => "old\n", 'after' => ''],
            ],
        ]], $this->sent());
        $this->assertDirectoryDoesNotExist("{$this->home}/kept/call-1");
    }

    public function test_the_texts_of_several_files_in_one_file_come_out_as_they_were(): void
    {
        $texts = [
            'open.txt' => 'no end of the line',
            'empty.txt' => '',
            'blank.txt' => "\n\none\n\n",
            'signs.txt' => "==> other.txt <==\n: 12: \"é\" \\\\n\n",
        ];

        $kept = "{$this->home}/kept/call-1";
        $paths = array_map(fn (string $name): string => "{$this->project}/{$name}", array_keys($texts));

        File::ensureDirectoryExists($kept);

        foreach (array_combine($paths, $texts) as $path => $text) {
            File::put($path, $text);
        }

        File::put("{$kept}/before", Process::run(['head', '-c', '1048577', ...$paths])->throw()->output());

        foreach ($paths as $path) {
            File::put($path, 'new');
        }

        $first = array_shift($paths);

        $this->report([$first => null, "{$this->project}/made.txt" => null, ...array_fill_keys($paths, null)]);

        $files = collect($this->sent()[0]['files']);

        $this->assertSame($texts, $files->pluck('before', 'path')->all());
        $this->assertSame(['update'], $files->pluck('type')->unique()->all());
    }

    public function test_what_an_agent_that_ended_left_behind_goes_after_a_day(): void
    {
        foreach (['old' => now()->subDays(2), 'fresh' => now()->subHour()] as $name => $time) {
            File::ensureDirectoryExists("{$this->home}/kept/{$name}");
            touch("{$this->home}/kept/{$name}", $time->getTimestamp());
        }

        $this->report(["{$this->project}/kept.txt" => "one\n"]);

        $this->assertSame(['fresh'], array_map(basename(...), File::directories("{$this->home}/kept")));
    }

    public function test_a_file_outside_behind_a_link_or_ignored_by_the_project_never_leaves_the_machine(): void
    {
        File::put("{$this->home}/outside.txt", "secret\n");
        File::link("{$this->home}/outside.txt", "{$this->project}/link.txt");
        File::link($this->home, "{$this->project}/folder");
        File::put("{$this->project}/keys.log", "secret\n");

        $this->report([
            "{$this->home}/outside.txt" => null,
            "{$this->project}/link.txt" => null,
            "{$this->project}/folder/outside.txt" => null,
            "{$this->project}/../outside.txt" => null,
            "{$this->project}/keys.log" => null,
        ]);

        $this->assertSame([], $this->sent());
    }

    public function test_a_file_in_a_worktree_the_project_ignores_is_reported_by_its_path_in_the_project(): void
    {
        File::put("{$this->project}/work/new.txt", "new\n");
        File::put("{$this->project}/work/keys.log", "secret\n");

        $this->report(["{$this->project}/work/new.txt" => null, "{$this->project}/work/keys.log" => null]);

        $this->assertSame(['work/new.txt'], Arr::pluck($this->sent(), 'files.0.path'));
    }

    public function test_a_file_that_is_no_text_or_too_large_is_named_without_its_text(): void
    {
        File::put("{$this->project}/picture.png", "\x89PNG\0\1");
        File::put("{$this->project}/large.txt", str_repeat('x', 1_048_577));

        $this->report(["{$this->project}/picture.png" => null, "{$this->project}/large.txt" => "small\n"]);

        $this->assertSame([
            ['path' => 'picture.png', 'type' => 'create', 'before' => '', 'after' => ''],
            ['path' => 'large.txt', 'type' => 'update', 'before' => '', 'after' => ''],
        ], $this->sent()[0]['files']);
    }

    /**
     * @param  list<string>  $answers  the statuses the journal gives, one for each try
     * @param  int  $tries
     */
    #[TestWith([['503', '000', '204'], 3])]
    #[TestWith([['422'], 1])]
    public function test_a_report_is_sent_until_the_journal_takes_or_refuses_it(array $answers, int $tries): void
    {
        File::put("{$this->home}/answers", implode("\n", $answers)."\n");

        $this->report(["{$this->project}/kept.txt" => "before\n"]);

        $this->assertCount($tries, $this->sent());
    }

    public function test_in_a_container_the_paths_start_at_the_copy_the_agent_works_in(): void
    {
        File::ensureDirectoryExists("{$this->project}/src");
        File::put("{$this->project}/src/new.txt", "new\n");

        $this->report(["{$this->project}/src/new.txt" => null], isContainer: true);

        $this->assertSame([$this->project], Arr::pluck($this->sent(), 'folder'));
        $this->assertSame(['src/new.txt'], Arr::pluck($this->sent(), 'files.0.path'));
    }

    public function test_many_files_go_in_reports_of_thirty_two_each_with_its_own_id(): void
    {
        $texts = [];

        foreach (range(1, 40) as $number) {
            File::put("{$this->project}/new-{$number}.txt", "new\n");
            $texts["{$this->project}/new-{$number}.txt"] = null;
        }

        $this->report($texts);

        $this->assertSame(['call-1', 'call-1.32'], Arr::pluck($this->sent(), 'id'));
        $this->assertSame(['call-1', 'call-1'], Arr::pluck($this->sent(), 'call'));
        $this->assertSame([32, 8], array_map(static fn (array $report): int => count($report['files']), $this->sent()));
    }

    /**
     * Runs the script after a line that named these files, as the hook script does.
     *
     * @param  array<string, string|null>  $texts  the text each file had before, by its path; null for one that was not there
     * @param  bool  $isContainer
     */
    private function report(array $texts, bool $isContainer = false): void
    {
        $kept = "{$this->home}/kept/call-1";

        File::ensureDirectoryExists($kept);
        File::put("{$kept}/names", implode("\n", array_keys($texts))."\n");

        foreach (array_filter(array_values($texts), is_string(...)) as $number => $text) {
            File::put($kept.'/'.($number + 1), $text);
        }

        Process::path($this->project)->env([
            'PATH' => "{$this->home}/bin:".getenv('PATH'),
            'SENT' => "{$this->home}/sent",
            'ANSWERS' => "{$this->home}/answers",
            'JOURNAL_BUNDLE' => resource_path('terminal'),
            'JOURNAL_ORIGIN_FILE' => "{$this->home}/server/origin",
            'JOURNAL_TOKEN' => 'token',
            'JOURNAL_PROJECT_ROOT' => $isContainer ? false : $this->project,
        ])->run([
            'sh',
            base_path('app/Drivers/resources/journal-file-report.sh'),
            $kept,
            'call-1',
            $isContainer ? "{$this->project}/src" : $this->project,
        ])->throw();
    }

    /**
     * The reports that were sent, in their order.
     *
     * @return list<array<string, mixed>>
     */
    private function sent(): array
    {
        $file = "{$this->home}/sent";

        if (! File::exists($file)) {
            return [];
        }

        return array_map(
            static fn (string $line): array => json_decode($line, true, flags: JSON_THROW_ON_ERROR),
            explode("\n", trim(File::get($file))),
        );
    }

    private function git(string $arguments): void
    {
        Process::path($this->project)
            ->run("git -c user.name=Test -c user.email=test@journal.test {$arguments}")
            ->throw();
    }
}
