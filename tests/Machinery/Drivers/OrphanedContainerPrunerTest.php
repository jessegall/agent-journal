<?php

declare(strict_types=1);

namespace Tests\Machinery\Drivers;

use App\Docker\ContainerOwnership;
use App\Docker\Dtos\ContainerStart;
use App\Drivers\AgentContainerService;
use App\Drivers\Enums\PruneTrigger;
use App\Drivers\OrphanedContainerPruner;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Tests\Support\Docker\AgentContainerRecording;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsMachinery(OrphanedContainerPruner::class)]
final class OrphanedContainerPrunerTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_startup_removes_a_proven_orphan_even_while_its_session_is_live(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $recording = $this->recordedContainer($session->id, AgentContainerRecording::INSTALLATION);

        $this->scan(PruneTrigger::Startup);

        $this->assertSame(1, $recording->removals);
        $this->assertSame(0, $recording->stops);
    }

    public function test_only_the_periodic_scan_prunes_containers_of_another_installation(): void
    {
        $recording = $this->recordedContainer((string) Str::ulid(), (string) Str::uuid());

        $this->scan(PruneTrigger::Startup);
        $this->assertSame(0, $recording->removals);

        $this->scan(PruneTrigger::Periodic);
        $this->assertSame(1, $recording->removals);
    }

    private function recordedContainer(string $sessionId, string $owner): AgentContainerRecording
    {
        config([
            'journal.docker.installation_id' => AgentContainerRecording::INSTALLATION,
            'journal.docker.daemon_id' => AgentContainerRecording::DAEMON,
        ]);

        $recording = new AgentContainerRecording();
        $recording->install();

        $labels = [
            AgentContainerService::SESSION_LABEL => $sessionId,
            AgentContainerService::TURN_LABEL => (string) Str::ulid(),
            ContainerOwnership::INSTALLATION => $owner,
            ContainerOwnership::DAEMON => AgentContainerRecording::DAEMON,
            ContainerOwnership::OPERATION => (string) Str::uuid(),
        ];
        $start = new ContainerStart('php:8.4-cli', 'recorded-container', ['sleep', '30'], labels: $labels);
        $recording->existing($start);

        return $recording;
    }

    private function scan(PruneTrigger $scan): void
    {
        $now = CarbonImmutable::parse('2026-12-07T00:00:00Z');
        $this->app->make(OrphanedContainerPruner::class)->scan($scan, $now);
    }
}
