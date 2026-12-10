<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Web;

use App\Deprecated\Http\Requests\Services\Enums\ServiceGroup;
use App\Deprecated\Http\ServiceReport;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * The Services page reads the engine's services from the updater's last observation and the agent daemon's
 * containers from the daemon; either is unavailable when nothing can say.
 */
#[TestsMachinery(ServiceReport::class)]
final class ServiceReportsTest extends TestCase
{
    public function test_the_engine_lists_each_observed_service_and_marks_the_one_that_stopped(): void
    {
        $this->observeInstallation([
            ['name' => 'web', 'type' => 'service', 'state' => 'healthy'],
            ['name' => 'queue', 'type' => 'service', 'state' => 'failing', 'code' => 'stopped', 'attempts' => 2,
                'exhausted' => false, 'since' => '2026-12-03T11:00:00Z'],
        ]);

        $page = $this->reports()->of(ServiceGroup::Engine);

        $this->assertTrue($page->isAvailable);
        $actual = array_map(fn ($record) => [$record->name, $record->isRunning, $record->state], $page->items);
        $this->assertSame(
            [['web', true, 'running'], ['queue', false, 'stopped']],
            $actual,
        );
    }

    public function test_the_engine_is_unavailable_where_no_updater_observes_it(): void
    {
        File::delete(base_path((string) config('journal.installation.faults')));

        $this->assertFalse($this->reports()->of(ServiceGroup::Engine)->isAvailable);
    }

    public function test_the_agents_list_each_container_the_daemon_holds(): void
    {
        $listed = (string) file_get_contents(base_path('tests/Deprecated/Fixtures/Docker/containers-list.json'));
        Http::fake(['*' => Http::response($listed)]);

        $page = $this->reports()->of(ServiceGroup::Agents);

        $this->assertTrue($page->isAvailable);
        $this->assertSame([true, false], array_map(fn ($record) => $record->isRunning, $page->items));
    }

    public function test_the_summary_counts_the_services_without_reading_any_container_usage(): void
    {
        $this->observeInstallation([
            ['name' => 'web', 'type' => 'service', 'state' => 'healthy'],
            ['name' => 'queue', 'type' => 'service', 'state' => 'failing', 'code' => 'stopped', 'attempts' => 2,
                'exhausted' => false, 'since' => '2026-12-03T11:00:00Z'],
        ]);
        $listed = (string) file_get_contents(base_path('tests/Deprecated/Fixtures/Docker/containers-list.json'));
        Http::fake(['*' => Http::response($listed)]);

        $summary = $this->reports()->summary();

        $this->assertSame([true, 2, 1], [$summary->engine->isAvailable, $summary->engine->count, $summary->engineDown]);
        $this->assertSame([true, 2], [$summary->agents->isAvailable, $summary->agents->count]);
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/stats'));
    }

    public function test_the_agents_are_unavailable_when_the_daemon_cannot_be_reached(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->assertFalse($this->reports()->of(ServiceGroup::Agents)->isAvailable);
    }

    /**
     * @param  list<array<string, mixed>>  $services
     */
    private function observeInstallation(array $services): void
    {
        $snapshot = ['version' => 1, 'observedAt' => now()->utc()->format('Y-m-d\TH:i:s\Z'), 'services' => $services];
        $path = base_path((string) config('journal.installation.faults'));
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($snapshot, JSON_THROW_ON_ERROR));
    }

    private function reports(): ServiceReport
    {
        return $this->app->make(ServiceReport::class);
    }
}
