<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\FolderScanWatcher;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PhpOption\None;

#[Tests(FolderScanWatcher::class)]
final class FolderScanWatcherTest extends EngineTestCase
{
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
        $call = new HookCall('PostToolUse', 'Bash', None::create(), [], ToolType::Shell, None::create());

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

        $this->assertSame([
            'type' => 'update',
            'added' => 1,
            'removed' => 1,
        ], collect($changes['src/notes.md'])->only('type', 'added', 'removed')->all());

        $this->assertContains(['type' => 'del', 'text' => 'two'], $changes['src/notes.md']['entries']);
        $this->assertSame('create', $changes['fresh.txt']['type']);
    }

    public function test_a_first_scan_reports_only_what_changed_since_its_cutoff(): void
    {
        File::put("{$this->root}/work/old.md", "kept\n");

        $report = $this->scan(time() + 60);

        $this->assertSame([], $report['changes'] ?? []);
    }

    /**
     * Runs the scan on the work folder and gives back the report it left, empty when it reported nothing.
     *
     * @param  int  $cutoff
     * @return array<string, mixed>
     */
    private function scan(int $cutoff): array
    {
        $environment = [
            'HOME' => "{$this->root}/home",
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
        $report = $reports === [] ? '{}' : File::get($reports[0]);

        array_map(File::delete(...), $reports);

        return json_decode($report, true, flags: JSON_THROW_ON_ERROR);
    }
}
