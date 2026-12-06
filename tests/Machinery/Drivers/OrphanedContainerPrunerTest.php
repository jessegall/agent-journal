<?php

declare(strict_types=1);

namespace Tests\Machinery\Drivers;

use App\Bus\AdvisoryLock;
use App\Bus\Routines\ActionDirection;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\AttemptSelection;
use App\Bus\Routines\HistoryPosition;
use App\Bus\Routines\Models\RoutineAttempt;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\ReadRoutineEntryId;
use App\Bus\Routines\RequestDescription;
use App\Bus\Routines\RoutineHistory;
use App\Bus\Routines\RoutineLock;
use App\Bus\Routines\RoutineRecord;
use App\Bus\Routines\RoutineType;
use App\Docker\ContainerOwnership;
use App\Docker\Dtos\ContainerStart;
use App\Drivers\AgentContainerService;
use App\Drivers\Enums\PruneTrigger;
use App\Drivers\OrphanedContainerPruner;
use App\Drivers\Routines\RoutineContainerOwnership;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Tests\Support\Database\PostgresLock;
use Tests\Support\Docker\AgentContainerRecording;
use Tests\Support\Docker\ContainerInventoryRecording;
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

    public function test_mixed_inventory_preserves_routine_owners_and_removes_only_the_proven_orphan(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        config([
            'journal.docker.installation_id' => AgentContainerRecording::INSTALLATION,
            'journal.docker.daemon_id' => AgentContainerRecording::DAEMON,
        ]);

        $activeIdentity = $this->routineIdentity('active', false);
        $lockName = $this->lockName($activeIdentity);
        $active = new AgentContainerRecording(
            containerId: 'active-routine',
            beforeInspection: fn () => $this->assertTrue(PostgresLock::holdsAdvisoryLock(AdvisoryLock::SPACE, $lockName)),
        );
        $sending = new AgentContainerRecording(containerId: 'sending-routine');
        $unknown = new AgentContainerRecording(containerId: 'unknown-routine');
        $orphan = new AgentContainerRecording(containerId: 'orphan');
        $foreign = new AgentContainerRecording(containerId: 'foreign');
        $inventory = new ContainerInventoryRecording([$active, $sending, $unknown, $orphan, $foreign]);
        $inventory->install();

        $ownership = $this->app->make(RoutineContainerOwnership::class);
        $sendingIdentity = $this->routineIdentity('sending', true);
        $secret = 'fixture-provider-credential';
        $transport = $this->localStart($session->id)->withEnvironmentEntry('PROVIDER_TOKEN', $secret);
        $active->existing($ownership->mark($transport, $activeIdentity));
        $sending->existing($ownership->mark($transport, $sendingIdentity));
        $unknown->existing($this->localStart($session->id)->withLabels([ContainerOwnership::OPERATION => 'routine/unknown']));
        $orphan->existing($this->localStart($session->id));
        $foreignId = (string) Str::ulid();
        $foreign->existing($this->localStart($foreignId)->withLabels([ContainerOwnership::INSTALLATION => (string) Str::uuid()]));

        config(['journal.docker.daemon_id' => 'different-daemon']);
        $this->scan(PruneTrigger::Startup);
        $this->assertSame(0, $orphan->removals);

        config(['journal.docker.daemon_id' => AgentContainerRecording::DAEMON]);
        $this->scan(PruneTrigger::Startup);
        $this->assertSame(1, $orphan->removals);
        $this->assertSame(0, $foreign->removals);

        $this->scan(PruneTrigger::Periodic);
        $this->assertSame(1, $foreign->removals);
        $this->assertSame(0, $active->removals);
        $this->assertSame(0, $sending->removals);
        $this->assertSame(0, $unknown->removals);
        $this->assertStringNotContainsString($secret, $this->historyOf($activeIdentity));
        $this->assertStringNotContainsString($secret, $this->historyOf($sendingIdentity));
    }

    private function lockName(ActionIdentity $identity): string
    {
        $reader = RoutineRecord::readerForId(ReadRoutineEntryId::class, $identity->entryId);

        return RoutineLock::key($reader->read()->get()->workflow_id);
    }

    private function historyOf(ActionIdentity $identity): string
    {
        $reader = RoutineRecord::readerForId(ReadRoutineEntryId::class, $identity->entryId);
        $entry = $reader->read()->get();

        return json_encode($entry->attributesToArray(), JSON_THROW_ON_ERROR);
    }

    private function routineIdentity(string $subject, bool $isSending): ActionIdentity
    {
        $type = new RoutineType('prune-fixture', 1);
        $run = RoutineRun::prepare($type, $subject, ['scope' => 'local']);
        $position = new HistoryPosition($run->id, HistoryPosition::MAIN, 0);
        $request = new RequestDescription($type, ['scope' => 'local']);
        $history = $this->app->make(RoutineHistory::class);
        $entry = $history->matchOrAppend($position, $request);
        $identity = new ActionIdentity($entry->id, ActionDirection::Forward);

        if ($isSending) {
            $selection = new AttemptSelection($identity, 1);
            $attempt = RoutineAttempt::ready($selection, $identity->key());
            $attempt->claim();
            $history->expire($run, $entry);
            $run->complete(['type' => 'void']);

            return $identity;
        }

        $history->complete($run, $entry, ['type' => 'string', 'value' => 'created'], null, null);

        return $identity;
    }

    private function localStart(string $sessionId): ContainerStart
    {
        return new ContainerStart('php:8.4-cli', 'recorded-container', ['sleep', '30'], labels: [
            AgentContainerService::SESSION_LABEL => $sessionId,
            AgentContainerService::TURN_LABEL => (string) Str::ulid(),
            ContainerOwnership::INSTALLATION => AgentContainerRecording::INSTALLATION,
            ContainerOwnership::DAEMON => AgentContainerRecording::DAEMON,
            ContainerOwnership::OPERATION => (string) Str::uuid(),
        ]);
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
