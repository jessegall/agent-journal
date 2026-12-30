<?php

declare(strict_types=1);

namespace Tests\Http\Live;

use App\Http\Console\UpdateLogReporter;
use App\Http\Live\UpdateLogShown;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateLogReporter::class)]
final class UpdateLogReporterTest extends EngineTestCase
{
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/update-log');

        File::ensureDirectoryExists("{$this->folder}/reports");

        config(['journal.updates.folder' => $this->folder]);
        Event::fake([UpdateLogShown::class]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_only_the_lines_not_sent_before_go_to_the_open_pages(): void
    {
        $this->writeLog(['Updating to bbbbbbb', 'Building', 'Updated']);

        $this->artisan('journal:update-log-reported', ['sent' => 1])->assertSuccessful();

        Event::assertDispatched(
            UpdateLogShown::class,
            static fn (UpdateLogShown $shown): bool => $shown->after === 1 && $shown->lines === ['Building', 'Updated'],
        );
    }

    public function test_more_than_a_broadcast_holds_leaves_the_oldest_lines_out(): void
    {
        $line = str_repeat('a', 2_500);

        $this->writeLog([$line, $line, $line]);

        $this->artisan('journal:update-log-reported', ['sent' => 0])->assertSuccessful();

        Event::assertDispatched(
            UpdateLogShown::class,
            static fn (UpdateLogShown $shown): bool => $shown->after === 1 && count($shown->lines) === 2,
        );
    }

    public function test_nothing_goes_when_the_log_did_not_grow(): void
    {
        $this->writeLog(['Updating to bbbbbbb']);

        $this->artisan('journal:update-log-reported', ['sent' => 1])->assertSuccessful();

        Event::assertNotDispatched(UpdateLogShown::class);
    }

    /**
     * @param  list<string>  $lines
     */
    private function writeLog(array $lines): void
    {
        File::put("{$this->folder}/reports/last.log", implode("\n", $lines)."\n");
    }
}
