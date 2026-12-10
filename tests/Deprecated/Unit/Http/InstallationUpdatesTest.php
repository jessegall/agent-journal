<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Http;

use App\Deprecated\Http\Enums\InstallationUpdateStep;
use App\Deprecated\Http\Exceptions\InstallationUpdateInvalid;
use App\Deprecated\Http\InstallationUpdateReader;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use JsonException;
use Tests\Deprecated\TestCase;

/**
 * The update bar distinguishes current, missing and invalid updater status.
 */
final class InstallationUpdatesTest extends TestCase
{
    private const string UPDATE = 'storage/framework/testing/installation-updates-test/update.json';

    private FileService $files;

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = $this->app->make(FileService::class);
        $file = FilePath::in(RootFolder::Project, self::UPDATE);

        if ($this->files->exists($file)) {
            $this->files->delete($file);
        }
    }

    public function test_a_written_update_reads_with_its_step(): void
    {
        $this->write(json_encode([
            'version' => 1,
            'commit' => 'b0dd1c10e73654a75a773edc505df16b6c7755a4',
            'subject' => 'Every port of the journal is in its own range',
            'step' => 'restarting',
            'startedAt' => '2026-12-03T11:59:18Z',
            'changedAt' => '2026-12-03T12:00:40Z',
            'installedCommit' => '669e94849b1a9e93c719b1915effe420e192811d',
        ], JSON_THROW_ON_ERROR));

        $update = $this->updates()->last()->get();

        $this->assertSame(InstallationUpdateStep::Restarting, $update->step);
    }

    public function test_a_missing_file_has_no_update(): void
    {
        $this->assertTrue($this->updates()->last()->isEmpty());
        $this->assertFalse($this->updates()->notice()->isInvalid);
    }

    public function test_a_broken_file_reports_invalid_status_and_keeps_the_cause(): void
    {
        $this->write('{"step":');

        $this->assertTrue($this->updates()->notice()->isInvalid);

        try {
            $this->updates()->last();
        } catch (InstallationUpdateInvalid $failure) {
            $this->assertInstanceOf(JsonException::class, $failure->getPrevious());

            return;
        }

        $this->fail('Invalid updater status did not raise its failure.');
    }

    private function write(string $text): void
    {
        $this->files->write(FilePath::in(RootFolder::Project, self::UPDATE), $text);
    }

    private function updates(): InstallationUpdateReader
    {
        return new InstallationUpdateReader($this->files, self::UPDATE);
    }
}
