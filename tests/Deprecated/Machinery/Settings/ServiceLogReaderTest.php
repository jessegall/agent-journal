<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Settings;

use App\Deprecated\Http\Requests\Services\Data\ServiceLogInput;
use App\Deprecated\Http\Requests\Services\Enums\ServiceGroup;
use App\Deprecated\Http\Requests\Services\ServiceLogReader;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * A service's last log lines are read only for a service the page lists: an engine service's from what the updater
 * wrote, an agent container's from the daemon.
 */
#[TestsMachinery(ServiceLogReader::class)]
final class ServiceLogReaderTest extends TestCase
{
    public function test_an_observed_engine_service_reads_its_written_log(): void
    {
        $this->observeInstallation('web');
        $this->writeLog('web', "web-1|ready\n");

        $log = $this->logs()(new ServiceLogInput(ServiceGroup::Engine, 'web'));

        $this->assertSame("web-1|ready\n", $log->text);
    }

    public function test_a_service_the_installation_does_not_run_has_no_log(): void
    {
        $this->observeInstallation('web');
        $this->writeLog('stray', "stray-1|up\n");

        $this->assertNull($this->logs()(new ServiceLogInput(ServiceGroup::Engine, 'stray'))->text);
    }

    public function test_a_container_the_daemon_does_not_hold_has_no_log(): void
    {
        $listed = (string) file_get_contents(base_path('tests/Deprecated/Fixtures/Docker/containers-list.json'));
        Http::fake(['*' => Http::response($listed)]);

        $this->assertNull($this->logs()(new ServiceLogInput(ServiceGroup::Agents, 'journal-agent-gone'))->text);
    }

    private function observeInstallation(string $service): void
    {
        $observedAt = now()->utc()->format('Y-m-d\TH:i:s\Z');
        $services = [['name' => $service, 'type' => 'service', 'state' => 'healthy']];
        $path = base_path((string) config('journal.installation.faults'));
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode(['version' => 1, 'observedAt' => $observedAt, 'services' => $services]));
    }

    private function writeLog(string $service, string $text): void
    {
        $folder = base_path((string) config('journal.installation.service_logs'));
        File::ensureDirectoryExists($folder);
        File::put("{$folder}/{$service}.log", $text);
    }

    private function logs(): ServiceLogReader
    {
        return $this->app->make(ServiceLogReader::class);
    }
}
