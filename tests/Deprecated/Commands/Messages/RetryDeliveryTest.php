<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Messages;

use App\Messages\Commands\RetryDelivery\RetryDeliveryCommand;
use App\Messages\Exceptions\InboxUnavailable;
use Carbon\CarbonImmutable;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

#[TestsCommand(RetryDeliveryCommand::class)]
final class RetryDeliveryTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = [];

    public function test_only_the_sender_can_queue_a_failed_message_again(): void
    {
        $this->journal->owner()
            ->agent('Planner')
            ->sharedInbox('Owner', 'Planner');
        $chat = $this->journal->sharedInboxOf('Owner', 'Planner');
        $message = $this->journal->postMessage('Owner', $chat, 'Run the build.');
        $message->failDelivery('The start was refused.', CarbonImmutable::now());

        $this->assertThrows(
            fn () => $this->journal->runAs('Planner', new RetryDeliveryCommand($message->inbox_id, $message->id)),
            InboxUnavailable::class,
        );
        $this->assertNotNull($message->refresh()->delivery_failed_at);

        $this->journal->actAs('Owner')->run(new RetryDeliveryCommand($message->inbox_id, $message->id));

        $message->refresh();
        $this->assertNull($message->delivery_failed_at);
        $this->assertNull($message->delivery_failure);
    }
}
