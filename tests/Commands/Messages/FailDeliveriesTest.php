<?php

declare(strict_types=1);

namespace Tests\Commands\Messages;

use App\Bus\Enums\CommandEntry;
use App\Messages\Commands\FailDeliveries\FailDeliveriesCommand;
use App\Sessions\Enums\StartRefusalType;
use Carbon\CarbonImmutable;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

#[TestsCommand(FailDeliveriesCommand::class)]
final class FailDeliveriesTest extends TestCase
{
    use CommitsHookRows;

    protected const array TABLES = [];

    public function test_a_failed_run_gives_up_on_the_waiting_messages_and_a_delivered_one_keeps_its_delivery(): void
    {
        $this->journal->owner()
            ->agent('Planner')
            ->sharedInbox('Owner', 'Planner');
        $chat = $this->journal->sharedInboxOf('Owner', 'Planner');
        $waiting = $this->journal->postMessage('Owner', $chat, 'Run the build.');
        $delivered = $this->journal->postMessage('Owner', $chat, 'Read the plan.');
        $delivered->markDelivered(CarbonImmutable::now());

        $this->journal->runAsJournal(
            CommandEntry::DriverWorker,
            'failed session run',
            new FailDeliveriesCommand($this->journal->agentCalled('Planner')->id),
        );

        $this->assertSame(StartRefusalType::ContainerUnavailable->explanation(), $waiting->refresh()->delivery_failure);
        $this->assertNotNull($waiting->delivery_failed_at);
        $this->assertNull($delivered->refresh()->delivery_failed_at);
    }
}
