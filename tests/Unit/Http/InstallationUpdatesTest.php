<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Enums\InstallationUpdateStep;
use App\Http\InstallationUpdates;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Tests\TestCase;

/**
 * The update bar reads the updater's last update: a written one as it stands, none where no updater wrote one or
 * where the file is no update.
 */
final class InstallationUpdatesTest extends TestCase
{
    private const string UPDATE = 'storage/framework/testing/installation-updates-test/update.json';

    private Files $files;

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = $this->app->make(Files::class);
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

    public function test_no_file_and_a_broken_file_read_as_no_update(): void
    {
        $this->assertTrue($this->updates()->last()->isEmpty());

        $this->write('{"step":');

        $this->assertTrue($this->updates()->last()->isEmpty());
    }

    private function write(string $text): void
    {
        $this->files->write(FilePath::in(RootFolder::Project, self::UPDATE), $text);
    }

    private function updates(): InstallationUpdates
    {
        return new InstallationUpdates($this->files, self::UPDATE);
    }
}
