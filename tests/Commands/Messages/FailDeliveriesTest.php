<?php

declare(strict_types=1);

namespace Tests\Commands\Messages;

use App\Actors\AttentionOrigin;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Bus\Enums\CommandEntry;
use App\Messages\Commands\FailDeliveries\FailDeliveriesCommand;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\StartRefusalType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

#[TestsCommand(FailDeliveriesCommand::class)]
final class FailDeliveriesTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = [];

    public function test_a_failed_run_gives_up_on_the_waiting_messages_and_a_delivered_one_keeps_its_delivery(): void
    {
        Queue::fake();
        $this->journal->owner()
            ->agent('Planner')
            ->sharedInbox('Owner', 'Planner');
        $chat = $this->journal->sharedInboxOf('Owner', 'Planner');
        $waiting = $this->journal->postMessage('Owner', $chat, 'Run the build.');
        $delivered = $this->journal->postMessage('Owner', $chat, 'Read the plan.');
        $delivered->markDelivered(CarbonImmutable::now());

        $unrelated = $this->journal->postMessage('Owner', $chat, 'Read the next plan.');
        $planner = $this->journal->actorCalled('Planner');
        $session = $this->journal->sessionOf('Planner');
        $turn = TurnRequest::forSession($session, 'Read inbox.', [
            AttentionOrigin::message($waiting->id)->keyFor($planner),
            AttentionOrigin::message($delivered->id)->keyFor($planner),
        ]);
        $this->journal->asSystem(new StartTurnCommand($turn));

        $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'failed session run',
            new FailDeliveriesCommand($planner->id, $turn->id),
        );

        $this->assertSame(StartRefusalType::ContainerUnavailable->explanation(), $waiting->refresh()->delivery_failure);
        $this->assertNotNull($waiting->delivery_failed_at);
        $this->assertNull($delivered->refresh()->delivery_failed_at);
        $this->assertNull($unrelated->refresh()->delivery_failed_at);
    }
}
