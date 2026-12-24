<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\FolderScanWatcher;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;

#[Tests(FolderScanWatcher::class)]
final class FolderScanWatcherTest extends EngineTestCase
{
    /**
     * The script.
     */
    private const string SCRIPT = 'app/Drivers/resources/journal-file-scan.sh';

    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/folder-scan-'.Str::random(8);

        File::ensureDirectoryExists("{$this->root}/work/src");
        File::ensureDirectoryExists("{$this->root}/home");

        File::put("{$this->root}/origin", "http://127.0.0.1:9\n");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_hook_calls_carry_no_changes_as_the_container_reports_them(): void
    {
        $call = new HookCall('PostToolUse', [], ToolType::Shell, toolName: new Some('Bash'), shellCall: None::create(), toolSummary: None::create());

        $this->assertSame([], new FolderScanWatcher()->changesOf($call));
    }

    public function test_the_scan_reports_a_change_a_shell_command_made_with_its_items(): void
    {
        File::put("{$this->root}/work/src/notes.md", "one\ntwo\nthree\n");

        $this->scan(time() + 60);

        Process::run(['sed', '-i', 's/two/TWO/', "{$this->root}/work/src/notes.md"])->throw();

        File::put("{$this->root}/work/fresh.txt", "hello\n");

        $report = $this->scan(0);

        $changes = collect($report['changes'])->keyBy('path');
        $actual = collect($changes['src/notes.md'])->only('type', 'added', 'removed')->all();

        $this->assertSame([
            'type' => 'update',
            'added' => 1,
            'removed' => 1,
        ], $actual);

        $this->assertContains([
            'type' => 'del',
            'text' => 'two',
        ], $changes['src/notes.md']['entries']);

        $this->assertSame('create', $changes['fresh.txt']['type']);
    }

    public function test_a_first_scan_reports_only_what_changed_since_its_cutoff(): void
    {
        File::put("{$this->root}/work/old.md", "kept\n");

        $report = $this->scan(time() + 60);

        $this->assertSame([], $report['changes']);
    }

    public function test_many_changed_files_are_all_reported_in_batches(): void
    {
        $this->scan(time() + 60);

        foreach (range(1, 40) as $number) {
            File::put("{$this->root}/work/src/file-{$number}.txt", "line {$number}\n");
        }

        $reported = $this->scanWithJournal();

        $this->assertCount(2, $reported);
        $this->assertCount(40, array_merge(...array_column($reported, 'changes')));
    }

    public function test_changes_a_journal_refused_are_reported_once_it_takes_them(): void
    {
        $this->scan(time() + 60);

        File::put("{$this->root}/work/fresh.txt", "hello\n");
        File::put("{$this->root}/refuse", '');

        $refused = $this->scanWithJournal();

        File::delete("{$this->root}/refuse");

        $reported = $this->scanWithJournal();

        $this->assertSame([], $refused);
        $this->assertSame('fresh.txt', $reported[0]['changes'][0]['path']);
        $this->assertSame('create', $reported[0]['changes'][0]['type']);
    }

    /**
     * Scans again with a mock journal that answers, and gives back the reports it took, in order.
     *
     * @return list<array<string, mixed>>
     */
    private function scanWithJournal(): array
    {
        $reports = "{$this->root}/reports";

        File::ensureDirectoryExists($reports);

        File::cleanDirectory($reports);

        $journal = MockServer::start(base_path('tests/Fixtures/FileScan/file-changes-journal.php'), [
            'REPORT_FOLDER' => $reports,
            'REFUSE_FILE' => "{$this->root}/refuse",
        ]);

        File::put("{$this->root}/origin", $journal->address()."\n");

        try {
            $this->scan(0);
        } finally {
            $journal->stop();
        }

        $files = File::glob("{$reports}/*.json");

        sort($files);

        return array_map(self::reportIn(...), $files);
    }

    /**
     * The report a file the mock journal kept holds.
     *
     * @param  string  $file
     * @return array<string, mixed>
     */
    private static function reportIn(string $file): array
    {
        return json_decode(File::get($file), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Runs the scan on the work folder and gives back the report it left, with no changes when it reported nothing.
     *
     * @param  int  $cutoff
     * @return array{changes: list<array<string, mixed>>}
     */
    private function scan(int $cutoff): array
    {
        $environment = [
            'HOME' => "{$this->root}/home",
            'JOURNAL_BUNDLE' => resource_path('terminal'),
            'JOURNAL_ORIGIN_FILE' => "{$this->root}/origin",
            'JOURNAL_TOKEN' => 'token',
        ];

        Process::env($environment)->run([
            'sh',
            base_path(self::SCRIPT),
            "{$this->root}/work",
            (string) $cutoff,
        ])->throw();

        $reports = File::glob("{$this->root}/home/.journal-scan/*/report.json");
        $report = $reports === [] ? '{"changes": []}' : File::get($reports[0]);

        array_map(File::delete(...), $reports);

        return json_decode($report, true, flags: JSON_THROW_ON_ERROR);
    }
}
