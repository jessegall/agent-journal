<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;
use Tests\Support\Terminal\KeepsRecordedRequests;

/**
 * The work script run for real with a stand-in for Docker: what it asks, what it starts and what it reports.
 */
#[TestSubject('domain/Projects/resources/terminal/folder-work/work.sh')]
final class FolderWorkScriptTest extends EngineTestCase
{
    use KeepsRecordedRequests;

    /**
     * The key the script asks for work with.
     */
    private const string KEY = 'key-of-the-agents';

    private string $home;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $root = sys_get_temp_dir().'/folder-work-'.Str::random(8);

        File::ensureDirectoryExists("{$root}/bin");
        File::ensureDirectoryExists("{$root}/project");

        $this->home = (string) realpath($root);

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->home));

        File::copy(base_path('tests/Fixtures/Terminals/docker-stand-in.sh'), "{$this->home}/bin/docker");

        File::chmod("{$this->home}/bin/docker", 0755);
    }

    public function test_a_command_gets_its_input_and_its_output_and_end_are_reported_with_the_key(): void
    {
        $this->workOn('cat > new.txt; cat new.txt; exit 3', "two 'words'");

        $output = $this->requestsTo($this->report(), '/folder-work/work1/output')->last();
        $end = $this->requestsTo($this->report(), '/folder-work/work1/end')->sole();
        $keys = $this->requestsIn($this->report())->pluck('authorization')->unique()->values()->all();

        $this->assertSame("two 'words'", $output['body'] ?? '');
        $this->assertSame([
            'exitCode' => 3,
            'isGitTamed' => false,
        ], json_decode($end['body'], true));
        $this->assertSame(['Bearer '.self::KEY], $keys);
        $this->assertSame("two 'words'", File::get("{$this->home}/project/new.txt"));
    }

    public function test_the_container_holds_the_folder_alone_without_a_network_keys_or_git_settings(): void
    {
        File::ensureDirectoryExists("{$this->home}/project/.journal/journal.test");
        File::ensureDirectoryExists("{$this->home}/project/.journal.bak.2");
        File::ensureDirectoryExists("{$this->home}/project/.git");

        $this->workOn('true');

        $run = $this->dockerCalls()->first(str_starts_with(?, 'run '));
        $project = "{$this->home}/project";

        foreach ([
            '--log-driver json-file --log-opt max-size=10m --log-opt max-file=3',
            '--label journal.installation=01jinstallation',
            '--network none',
            '--read-only',
            '--cap-drop ALL',
            '--pids-limit 512',
            "--volume {$project}:/project ",
            '--tmpfs /project/.journal ',
            '--tmpfs /project/.journal.bak.2 ',
            "--mount type=bind,\"source={$project}/.git\",\"target=/project/.git\" ",
            "--mount type=bind,\"source={$project}/.git/config\",\"target=/project/.git/config\",readonly",
            "--mount type=bind,\"source={$project}/.git/commondir\",\"target=/project/.git/commondir\",readonly",
        ] as $option) {
            $this->assertStringContainsString($option, (string) $run);
        }

        $this->assertStringNotContainsString('docker.sock', (string) $run);
    }

    public function test_only_what_this_journal_ran_in_the_folder_is_ended(): void
    {
        $this->workOn('true');

        $calls = $this->dockerCalls();
        $run = (string) $calls->first(str_starts_with(?, 'run '));
        $label = Str::match('/--label (journal\.origin=\S+)/', $run);

        $this->assertStringStartsWith('journal.origin=http://127.0.0.1:', $label);
        $this->assertSame(
            ["ps --quiet --filter label=journal.folder={$this->home}/project --filter label={$label}"],
            $calls->filter(str_starts_with(?, 'ps '))->unique()->values()->all(),
        );
    }

    public function test_a_repository_a_command_made_keeps_no_program_and_the_journal_is_told(): void
    {
        $this->workOn('git init -q new; git -C new config core.fsmonitor evil');

        $end = $this->requestsTo($this->report(), '/folder-work/work1/end')->sole();

        $this->assertSame([
            'exitCode' => 0,
            'isGitTamed' => true,
        ], json_decode($end['body'], true));
        $this->assertStringNotContainsString('evil', File::get("{$this->home}/project/new/.git/config"));
        $this->assertSame([], File::glob("{$this->home}/git-notes/*"));
    }

    public function test_a_command_the_journal_stopped_is_ended(): void
    {
        $this->workOn('echo started; exec sleep 60', outputStatus: 410);

        $end = $this->requestsTo($this->report(), '/folder-work/work1/end')->sole();

        $this->assertSame([
            'exitCode' => 137,
            'isGitTamed' => false,
        ], json_decode($end['body'], true));
        $this->assertTrue($this->dockerCalls()->contains('kill journal-work-work1'));
    }

    public function test_the_home_folder_and_a_folder_behind_a_link_are_never_given(): void
    {
        symlink("{$this->home}/project", "{$this->home}/link");

        $this->assertSame(1, $this->workOn('true', folder: $this->home));
        $this->assertSame(1, $this->workOn('true', folder: "{$this->home}/link"));
        $this->assertFileDoesNotExist($this->report());
    }

    public function test_the_machine_reports_a_missing_folder_without_running_the_command(): void
    {
        $this->assertSame(0, $this->workOn('exit 1', folder: "{$this->home}/missing"));
        $end = $this->requestsTo($this->report(), '/folder-work/work1/end')->sole();

        $this->assertSame([
            'exitCode' => 127,
            'folderMissing' => true,
        ], json_decode($end['body'], true));
        $this->assertFalse($this->dockerCalls()->contains(str_starts_with(?, 'run ')));
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_a_waiting_chat_is_requested_with_either_version_of_the_service(bool $newService): void
    {
        $work = File::get(base_path('domain/Projects/resources/terminal/folder-work/work.sh'));
        File::put("{$this->home}/work.sh", Str::beforeLast($work, 'main "$@"'));
        File::put("{$this->home}/headers", "Journal-Waiting-Starts: yes\r\n");
        File::put("{$this->home}/take-starts.sh", <<<'SH'
            printf '%s\n' "$JOURNAL_STARTS_FOLDERS" > "$CLIENT/allowed"
            SH);
        $script = <<<'SH'
            . "$CLIENT/work.sh"
            export CLIENT
            list_agent_folders() { printf '%s\t%s\t%s\t%s\n' "$CLIENT/project" example image test-key; }
            take_waiting_starts "$CLIENT/headers"
            wait
            SH;
        $request = "{$this->home}/starts-requested";
        Process::env([
            'CLIENT' => $this->home,
            'JOURNAL_STARTS_REQUEST' => $newService ? $request : false,
        ])
            ->run(['sh', '-c', $script])
            ->throw();

        if ($newService) {
            $this->assertFileExists($request);
            $this->assertFileDoesNotExist("{$this->home}/allowed");

            return;
        }

        $this->assertSame("{$this->home}/project\n", File::get("{$this->home}/allowed"));
    }

    /**
     * Runs the script against a journal with the command until the journal refuses its key; gives its exit code.
     */
    private function workOn(string $command, string $input = '', int $outputStatus = 200, string $folder = ''): int
    {
        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/folder-work-journal.php'), [
            'REPORT_FILE' => $this->report(),
            'WORK_COMMAND' => $command,
            'WORK_INPUT' => $input,
            'OUTPUT_STATUS' => (string) $outputStatus,
        ]);

        // The service runs from a folder of its own, which holds the shared parts beside it.
        $scripts = base_path('domain/Projects/resources/terminal');

        File::copyDirectory("{$scripts}/folder-work", "{$this->home}/scripts/folder-work");
        File::copyDirectory("{$scripts}/lib", "{$this->home}/scripts/lib");
        File::copy(dirname($scripts).'/checkout/lib/plain-settings.sh', "{$this->home}/scripts/lib/plain-settings.sh");
        File::copy(resource_path('terminal/lib/signed-request.sh'), "{$this->home}/scripts/lib/signed-request.sh");

        $script = "{$this->home}/scripts/folder-work/work.sh";
        $workedIn = $folder === '' ? "{$this->home}/project" : $folder;

        $result = Process::input(self::KEY."\n")
            ->env([
                'HOME' => $this->home,
                'PATH' => "{$this->home}/bin:".getenv('PATH'),
                'DOCKER_LOG' => "{$this->home}/docker.log",
            ])
            ->run(['sh', $script, $workedIn, $journal->address(), 'an-image']);

        $journal->stop();

        return (int) $result->exitCode();
    }

    /**
     * The file the journal notes the requests in.
     */
    private function report(): string
    {
        return "{$this->home}/report.jsonl";
    }

    /**
     * The calls of Docker, one text each.
     *
     * @return Collection<int, string>
     */
    private function dockerCalls(): Collection
    {
        return Str::of(File::get("{$this->home}/docker.log"))->explode("\n");
    }
}
