<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Jobs;

use App\Engine\Options\Some;
use Domain\Machines\Commands\RecordMachineConnection\RecordMachineConnectionCommand;
use Domain\Machines\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Machines\Data\MachineConnectionData;
use Domain\Machines\Jobs\TellConnections;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TellConnections::class)]
final class TellConnectionsTest extends EngineTestCase
{
    use ReachesConnectionService;

    public function test_the_service_is_told_the_doors_the_lines_and_no_key_of_the_journal(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        [, $offer] = $this->offerProcessLine();

        $state = $this->toldState();

        $this->assertSame(['front' => 'journal.example', 'network' => false], $state['doors']);
        $this->assertSame([], $state['machines']);
        $until = $offer->code_expires_at->getTimestamp();

        $this->assertSame(
            [['meeting' => $offer->id, 'code' => $offer->code_digest->get(), 'until' => $until]],
            $state['lines'],
        );
        $this->assertNull($state['journal_key']);
        $this->assertSame(1, $state['revision']);
        $secret = "Bearer {$this->toService}";

        Http::assertSent(static fn (Request $request): bool => $request->hasHeader('Authorization', $secret));
    }

    public function test_after_the_yes_the_state_names_the_key_and_the_signed_yes_follows(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machine = $this->processMachine();
        $sent = Http::recorded()->map(static fn (array $pair): string => $pair[0]->url())->values()->all();
        $yes = Http::recorded(static fn (Request $request): bool => str_ends_with($request->url(), '/yes'))->last()[0];
        [$signature, $text] = explode("\n", $yes->body());
        $key = base64_decode(MachineKeys::query()->sole()->order_key, true);

        $this->assertStringEndsWith('/state', $sent[count($sent) - 2]);
        $this->assertStringEndsWith("/machines/{$machine->id}/yes", $sent[count($sent) - 1]);
        $this->assertTrue(sodium_crypto_sign_verify_detached(base64_decode($signature, true), "yes\n{$text}", $key));
        $this->assertSame(hash('sha256', 'tower'), json_decode($text, true)['key']);
        $this->assertSame(
            [['id' => $machine->id, 'key' => hash('sha256', 'tower'), 'events_from' => 0, 'is_online' => false]],
            $this->toldState()['machines'],
        );
        $this->assertSame([], $this->toldState()['lines']);
    }

    public function test_the_first_yes_names_the_owner_to_a_machine_whose_line_named_protocol_2(): void
    {
        $owner = $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        [, $offer] = $this->offerProcessLine();

        $this->enroll($offer, 'tower', protocol: 2);
        $this->approve($offer->refresh(), 'tower');

        $this->assertSame($owner->actorId(), $this->lastYes()['owner']);
    }

    public function test_the_yes_names_the_owner_only_for_a_machine_of_protocol_2(): void
    {
        $owner = $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $this->assertArrayNotHasKey('owner', $this->lastYes());

        $data = MachineConnectionData::validateAndCreate([
            'door' => 'front', 'caller' => 'unknown', 'version' => '1.1.0', 'protocol' => 2, 'system' => 'linux-arm',
            'docker' => 'on', 'places' => 2, 'memoryBytes' => 1, 'diskBytes' => 1, 'hasYes' => false,
        ]);

        $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), $data));

        $this->assertSame($owner->actorId(), $this->lastYes()['owner']);
    }

    /**
     * The text of the last yes that was passed to the service.
     *
     * @return array<string, mixed>
     */
    private function lastYes(): array
    {
        $yes = Http::recorded(static fn (Request $request): bool => str_ends_with($request->url(), '/yes'))->last()[0];

        return json_decode(explode("\n", $yes->body())[1], true);
    }

    public function test_a_removed_machine_and_its_open_line_are_gone_from_the_state(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machine = $this->processMachine();

        $this->offerProcessLine(new Some($machine->id));
        $this->dispatch(new RemoveMachineCommand($machine->id));

        $this->assertSame([], $this->toldState()['machines']);
        $this->assertSame([], $this->toldState()['lines']);
    }

    public function test_a_journal_without_its_keys_tells_nothing(): void
    {
        $this->reachConnectionService();

        $this->app->call([new TellConnections(), 'handle']);

        Http::assertNothingSent();
    }

    public function test_every_door_is_closed_when_it_is_told_to(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();
        $this->processMachine();

        $this->app->call([new TellConnections(isClosed: true), 'handle']);

        $this->assertSame(['front' => null, 'network' => false], $this->toldState()['doors']);
        $this->assertSame([], $this->toldState()['machines']);
    }
}
