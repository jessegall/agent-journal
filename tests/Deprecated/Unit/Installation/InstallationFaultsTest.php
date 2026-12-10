<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Installation;

use App\Deprecated\Http\InstallationFaultReader;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\Deprecated\TestCase;

/**
 * The journal reads the updater's snapshot through its files: a valid file is the installation as observed, and a
 * missing one is unavailable without a word, and an untrustworthy one is unavailable with a warning logged.
 */
final class InstallationFaultsTest extends TestCase
{
    private FilePath $faults;

    private FileService $files;

    protected function setUp(): void
    {
        parent::setUp();

        $this->faults = FilePath::in(RootFolder::Temporary, 'installation-faults-test/faults.json');
        $this->files = $this->app->make(FileService::class);

        if (! $this->files->isFolder($this->faults->parent())) {
            $this->files->makeFolder($this->faults->parent(), Permission::Shared);
        }

        if ($this->files->exists($this->faults)) {
            $this->files->delete($this->faults);
        }
    }

    public function test_a_valid_file_reads_as_the_observed_installation(): void
    {
        $this->files->write($this->faults, json_encode([
            'version' => 1,
            'observedAt' => '2026-11-28T15:29:00Z',
            'services' => [['name' => 'web', 'type' => 'service', 'state' => 'healthy']],
        ], JSON_THROW_ON_ERROR));
        $log = Mockery::mock(LoggerInterface::class);
        $log->shouldNotReceive('warning');

        $snapshot = new InstallationFaultReader($this->files, $this->faults, $log)->read($this->now());

        $this->assertTrue($snapshot->isAvailable);
        $this->assertTrue($snapshot->configures('web'));
    }

    public function test_a_missing_file_is_unavailable_and_not_logged(): void
    {
        $log = Mockery::mock(LoggerInterface::class);
        $log->shouldNotReceive('warning');

        $snapshot = new InstallationFaultReader($this->files, $this->faults, $log)->read($this->now());

        $this->assertFalse($snapshot->isAvailable);
    }

    public function test_an_invalid_file_is_unavailable_and_logged(): void
    {
        $this->files->write($this->faults, '{"version": 2}');
        $log = Mockery::mock(LoggerInterface::class);
        $log->shouldReceive('warning')->once();

        $snapshot = new InstallationFaultReader($this->files, $this->faults, $log)->read($this->now());

        $this->assertFalse($snapshot->isAvailable);
    }

    private function now(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-11-28T15:30:00Z');
    }
}
