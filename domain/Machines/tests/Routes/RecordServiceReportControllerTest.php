<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Routes;

use Domain\Machines\Http\Controllers\RecordServiceReportController;
use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordServiceReportController::class)]
final class RecordServiceReportControllerTest extends EngineTestCase
{
    use ReachesConnectionService;

    public function test_an_unknown_machine_is_put_on_its_line_once(): void
    {
        $this->withExceptionHandling();
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        [, $offer] = $this->offerProcessLine();

        $this->signOut();

        $this->tell($this->enrolled($offer->id, 'tower'))->assertOk()->assertJsonStructure(['revision']);
        $this->tell($this->enrolled($offer->id, 'tower'))->assertOk();
        $this->tell($this->enrolled($offer->id, 'stranger'))->assertStatus(409);
        $this->tell($this->enrolled(str_repeat('0', 26), 'tower'))->assertNotFound();
        $this->assertSame(hash('sha256', 'tower'), $offer->refresh()->key_digest->get());
        $this->assertSame(0, Machine::query()->count());
    }

    public function test_the_reports_of_a_known_machine_keep_what_it_says(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $this->signOut();

        Http::fake();

        $this->tell($this->connected($machineId, ''))->assertOk();

        $machine = Machine::query()->findOrFail($machineId);

        $this->assertTrue($machine->isConnectedToService());
        $this->assertSame('network', $machine->connected_door->get());
        $this->assertSame('1.0.0', $machine->program_version->get());
        Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), "/machines/{$machineId}/yes"));

        $this->tell(['type' => 'event', 'machine' => $machineId, 'event' => [
            'type' => 'room', 'number' => 4, 'at' => 1, 'places' => 2, 'free_memory_bytes' => 1,
            'free_disk_bytes' => 1, 'docker' => 'off',
        ]])->assertOk();
        $this->tell(['type' => 'twice', 'machine' => $machineId, 'door' => 'front', 'caller' => 'unknown'])->assertOk();
        $this->tell(['type' => 'gone', 'machine' => $machineId, 'at' => now()->getTimestamp()])->assertOk();

        $machine = Machine::query()->findOrFail($machineId);

        $this->assertSame(5, $machine->events_from);
        $this->assertSame(2, $machine->allowed_places->get());
        $this->assertSame('off', $machine->docker->get());
        $this->assertTrue($machine->twice_at->isDefined());
        $this->assertFalse($machine->isConnectedToService());
    }

    public function test_a_machine_the_journal_does_not_know_is_a_404(): void
    {
        $this->reachConnectionService();

        $this->tell(['type' => 'gone', 'machine' => str_repeat('0', 26), 'at' => 1])->assertNotFound();
        $this->tell(['type' => 'alive'])->assertOk();
    }

    public function test_only_the_secret_of_the_service_is_heard(): void
    {
        $this->withExceptionHandling();
        $this->reachConnectionService();

        $this->postJson('/machines/service/reports', ['type' => 'alive', 'revision' => 0])->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function tell(array $report): TestResponse
    {
        return $this->withToken($this->toJournal)->postJson('/machines/service/reports', ['revision' => 0, ...$report]);
    }

    /**
     * @return array<string, mixed>
     */
    private function enrolled(string $meeting, string $key): array
    {
        return [
            'type' => 'enrolled', 'meeting' => $meeting, 'key' => hash('sha256', $key), 'door' => 'front',
            'caller' => 'unknown', 'protocol' => 1, 'name' => 'Tower', 'places' => 3, 'memory_bytes' => 4096,
            'disk_bytes' => 8192,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function connected(string $machineId, string $meeting): array
    {
        return [
            'type' => 'connected', 'machine' => $machineId, 'door' => 'network', 'caller' => '192.168.1.9',
            'hello' => [
                'protocol' => 1, 'version' => '1.0.0', 'running_since' => 1, 'system' => 'linux-arm', 'docker' => 'on',
                'clock' => 1, 'highest_order' => 0, 'meeting' => $meeting, 'places' => 3, 'memory_bytes' => 4096,
                'disk_bytes' => 8192, 'update_refused' => '', 'first' => 0,
            ],
        ];
    }
}
